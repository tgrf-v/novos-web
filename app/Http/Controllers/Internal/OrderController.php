<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssignOrderRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Models\OrderInvoice;
use App\Models\OrderItemDetail;
use App\Models\OrderStatusHistory;
use App\Models\User;
use App\Models\Chat;
use App\Models\ChatMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Notification;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = $this->buildFilteredQuery($request);

        $orders = $query->latest()
            ->get()
            ->map(function ($order) {
                $statusMap = $this->getStatusMap();
                $produk = $order->designRequest
                    ? 'Jersey ' . $order->designRequest->team_name
                    : 'Jersey Custom';

                $assigneeId = $order->assignee_id;
                $assigneeName = $order->assignee ? $order->assignee->name : null;

                return [
                    'id'       => $order->id,
                    'order_id' => $order->order_number,
                    'customer' => $order->user->name ?? 'Unknown',
                    'produk'   => $produk,
                    'qty'      => $order->orderItems->sum('qty'),
                    'total'    => (float) ($order->total_price ?? 0),
                    'assignee_id' => $assigneeId,
                    'assignee' => $assigneeName,
                    'status'   => $statusMap[$order->status] ?? $order->status,
                    'priority' => $order->designRequest?->priority ?? 'normal',
                    'created_at' => $order->created_at->format('d/m/Y'),
                ];
            })
            ->toArray();

        $activeFilter = $request->query('status');
        $activeDateFrom = $request->query('date_from');
        $activeDateTo = $request->query('date_to');
        $activeAssignee = $request->query('assignee');
        $activePriority = $request->query('priority');

        $colorKeys = ['purple', 'blue', 'orange', 'green', 'gray'];
        $assignees = User::with('role')
            ->whereHas('role', fn($q) => $q->where('name', 'Admin'))
            ->get()
            ->map(function ($user) use ($colorKeys) {
                return [
                    'id'    => $user->id,
                    'name'  => $user->name,
                    'color' => $colorKeys[array_rand($colorKeys)],
                ];
            })
            ->toArray();

        return view('internal.daftar-pesanan', compact('orders', 'assignees', 'activeFilter', 'activeDateFrom', 'activeDateTo', 'activeAssignee', 'activePriority'));
    }

    private function getStatusMap(): array
    {
        return [
            'menunggu_pembayaran' => 'menunggu_pembayaran',
            'dikonfirmasi'       => 'menunggu_acc',
            'disetujui'          => 'tahap_desain',
            'di_design'          => 'tahap_desain',
            'siap_cetak'         => 'tahap_produksi',
            'menunggu_spk'       => 'menunggu_spk',
            'diproduksi'         => 'tahap_produksi',
            'pelunasan'          => 'pelunasan',
            'selesai'            => 'selesai',
            'dibatalkan'         => 'dibatalkan',
        ];
    }

    private function buildFilteredQuery(Request $request)
    {
        $dbStatuses = ['menunggu_pembayaran', 'dikonfirmasi', 'disetujui', 'di_design', 'siap_cetak', 'menunggu_spk', 'diproduksi', 'pelunasan', 'selesai', 'dibatalkan'];
        $statusMap = $this->getStatusMap();

        $query = Order::with(['user', 'orderItems', 'designRequest', 'assignee'])
            ->whereIn('status', $dbStatuses);

        // Status filter
        $filterStatus = $request->query('status');
        if ($filterStatus && in_array($filterStatus, array_values($statusMap))) {
            $filteredDbStatuses = array_keys(array_filter($statusMap, fn($v) => $v === $filterStatus));
            $query->whereIn('status', $filteredDbStatuses);
        }

        // Assignee filter
        $filterAssignee = $request->query('assignee');
        if ($filterAssignee === 'unassigned') {
            $query->whereNull('assignee_id');
        } elseif ($filterAssignee) {
            $query->where('assignee_id', $filterAssignee);
        }

        // Priority filter (from design_requests)
        $filterPriority = $request->query('priority');
        if ($filterPriority) {
            $query->whereHas('designRequest', fn($q) => $q->where('priority', $filterPriority));
        }

        // Date range filter
        $activeDateFrom = $request->query('date_from');
        $activeDateTo = $request->query('date_to');

        if ($activeDateFrom && preg_match('/^\d{4}-\d{2}-\d{2}$/', $activeDateFrom)) {
            $query->whereDate('created_at', '>=', $activeDateFrom);
        }
        if ($activeDateTo && preg_match('/^\d{4}-\d{2}-\d{2}$/', $activeDateTo)) {
            $query->whereDate('created_at', '<=', $activeDateTo);
        }

        return $query;
    }

    public function show(Order $order)
    {
        $rawStatus = $order->status;

        $order->load([
            'user',
            'orderItems',
            'itemDetails',
            'designRequest',
            'payment',
            'statusHistories.changedBy',
            'productionTask.assignedTo',
        ]);

        // Status view mapping
        $badgeStatusMap = [
            'menunggu_pembayaran' => ['label' => 'Menunggu Pembayaran', 'badge' => 'orange'],
            'dikonfirmasi'       => ['label' => 'Dikonfirmasi',        'badge' => 'blue'],
            'disetujui'          => ['label' => 'Tahap Desain',        'badge' => 'blue'],
            'di_design'          => ['label' => 'Tahap Desain',        'badge' => 'blue'],
            'siap_cetak'         => ['label' => 'Siap Cetak',          'badge' => 'indigo'],
            'menunggu_spk'       => ['label' => 'Menunggu SPK',        'badge' => 'yellow'],
            'diproduksi'         => ['label' => 'Produksi',            'badge' => 'purple'],
            'pelunasan'          => ['label' => 'Pelunasan',           'badge' => 'yellow'],
            'selesai'            => ['label' => 'Selesai',             'badge' => 'green'],
            'dibatalkan'         => ['label' => 'Dibatalkan',          'badge' => 'red'],
        ];

        $badgeStatusCodeMap = [
            'menunggu_pembayaran' => 'menunggu_pembayaran',
            'dikonfirmasi'       => 'menunggu_acc',
            'disetujui'          => 'tahap_desain',
            'di_design'          => 'tahap_desain',
            'siap_cetak'         => 'siap_cetak',
            'menunggu_spk'       => 'menunggu_spk',
            'diproduksi'         => 'tahap_produksi',
            'pelunasan'          => 'pelunasan',
            'selesai'            => 'selesai',
            'dibatalkan'         => 'dibatalkan',
        ];

        $badgeLabel = $badgeStatusMap[$order->status]['label'] ?? $order->status;
        $badgeType  = $badgeStatusMap[$order->status]['badge'] ?? 'gray';

        // Sizes
        $sizes = [];
        foreach ($order->orderItems as $item) {
            $sizes[$item->size] = $item->qty;
        }

        // Design files
        $designFiles = [];
        if ($order->designRequest) {
            $logoPath = $order->designRequest->logo;

            if ($order->designRequest->design_files) {
                foreach ($order->designRequest->design_files as $i => $file) {
                    $role = $file['role'] ?? null;
                    if ($role) {
                        $isLogo = ($role === 'logo');
                    } else {
                        // Fallback logic for old orders
                        $isLogo = ($i === 0 && $logoPath && isset($file['path']) && $file['path'] === $logoPath);
                    }

                    $mime = $file['type'] ?? null;
                    if (!$mime && isset($file['path'])) {
                        $ext = strtolower(pathinfo($file['path'], PATHINFO_EXTENSION));
                        $imageExts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp', 'ico'];
                        $mime = in_array($ext, $imageExts) ? 'image/' . ($ext === 'jpg' ? 'jpeg' : $ext) : null;
                    }

                    $designFiles[] = [
                        'name' => $file['name'],
                        'url' => asset('storage/' . $file['path']),
                        'path' => $file['path'],
                        'role' => $role,
                        'type' => $isLogo ? 'logo' : 'design',
                        'size' => $file['size'] ?? null,
                        'mime' => $mime,
                    ];
                }
            }

            // For existing orders where logo is NOT in design_files
            if ($logoPath) {
                $alreadyInDesignFiles = false;
                if ($order->designRequest->design_files) {
                    foreach ($order->designRequest->design_files as $f) {
                        if (isset($f['path']) && $f['path'] === $logoPath) {
                            $alreadyInDesignFiles = true;
                            break;
                        }
                    }
                }
                if (!$alreadyInDesignFiles) {
                    $logoMime = null;
                    $logoExt = strtolower(pathinfo($logoPath, PATHINFO_EXTENSION));
                    $imageExts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp', 'ico'];
                    if (in_array($logoExt, $imageExts)) {
                        $logoMime = 'image/' . ($logoExt === 'jpg' ? 'jpeg' : $logoExt);
                    }

                    array_unshift($designFiles, [
                        'name' => basename($logoPath),
                        'url' => asset('storage/' . $logoPath),
                        'type' => 'logo',
                        'mime' => $logoMime,
                    ]);
                }
            }
        }

        // History notes — only real (non-auto-generated) notes
        $autoGeneratedPrefixes = [
            'Status berubah menjadi',
            'Produksi:',
            'Design selesai',
            'Pembayaran divalidasi',
            'Desain disetujui',
        ];
        $historyNotes = [];
        foreach ($order->statusHistories as $h) {
            $note = $h->notes;
            if (empty($note)) continue;

            $isAuto = false;
            foreach ($autoGeneratedPrefixes as $prefix) {
                if (str_starts_with($note, $prefix)) { $isAuto = true; break; }
            }
            if ($isAuto) continue;

            $roleName = $h->changedBy?->role?->name;
            $origin = match ($roleName) {
                'Design'   => 'Design',
                'Customer' => 'Customer',
                'Produksi' => str_contains($note, 'printing') ? 'Produksi (Printing)'
                            : (str_contains($note, 'jahit')    ? 'Produksi (Jahit)'
                            : (str_contains($note, 'qc') || str_contains($note, 'QC') ? 'Produksi (QC)' : 'Produksi')),
                null       => 'Sistem',
                default    => $roleName,
            };

            $historyNotes[] = [
                'date'   => $h->created_at->format('j M Y, H:i'),
                'user'   => $h->changedBy?->name ?? 'Sistem',
                'origin' => $origin,
                'note'   => $note,
            ];
        }

        // Status history table
        $statusHistory = [];
        foreach ($order->statusHistories as $h) {
            $note = $h->notes;
            if (!empty($note)) {
                foreach ($autoGeneratedPrefixes as $prefix) {
                    if (str_starts_with($note, $prefix)) { $note = '-'; break; }
                }
            } else {
                $note = '-';
            }
            $statusHistory[] = [
                'date'   => $h->created_at->format('j M Y, H:i'),
                'status' => $badgeStatusCodeMap[$h->status] ?? $h->status,
                'note'   => $note,
            ];
        }

        // Stepper
        $stepOrder = ['menunggu_pembayaran', 'dikonfirmasi', 'di_design', 'menunggu_spk', 'siap_cetak', 'diproduksi', 'pelunasan', 'selesai'];
        $stepLabels = [
            'menunggu_pembayaran' => 'Menunggu Pembayaran',
            'dikonfirmasi'       => 'Dikonfirmasi',
            'di_design'          => 'Tahap Desain',
            'menunggu_spk'       => 'Menunggu SPK',
            'siap_cetak'         => 'Siap Cetak',
            'diproduksi'         => 'Produksi',
            'pelunasan'          => 'Pelunasan',
            'selesai'            => 'Selesai',
        ];

        $statusToStepMap = [
            'menunggu_pembayaran' => 'menunggu_pembayaran',
            'dikonfirmasi'        => 'dikonfirmasi',
            'disetujui'           => 'dikonfirmasi',
            'di_design'           => 'di_design',
            'menunggu_spk'        => 'menunggu_spk',
            'siap_cetak'          => 'siap_cetak',
            'diproduksi'          => 'diproduksi',
            'pelunasan'           => 'pelunasan',
            'selesai'             => 'selesai',
        ];

        $currentStepKey = $statusToStepMap[$order->status] ?? $order->status;
        $currentIdx = array_search($currentStepKey, $stepOrder);

        if ($currentIdx === false && $order->status === 'dibatalkan') {
            $lastNonCancel = null;
            foreach ($order->statusHistories as $h) {
                if ($h->status !== 'dibatalkan') {
                    $lastNonCancel = $h;
                }
            }
            $lastStatusKey = $lastNonCancel ? ($statusToStepMap[$lastNonCancel->status] ?? $lastNonCancel->status) : 'menunggu_pembayaran';
            $currentIdx = array_search($lastStatusKey, $stepOrder);
            if ($currentIdx === false) $currentIdx = -1;
        } elseif ($currentIdx === false) {
            $currentIdx = -1;
        }

        $stepDates = [];
        foreach ($order->statusHistories as $h) {
            $mappedStatus = $statusToStepMap[$h->status] ?? $h->status;
            if (!isset($stepDates[$mappedStatus])) {
                $stepDates[$mappedStatus] = $h->created_at->format('j M Y');
            }
        }

        $steps = [];
        foreach ($stepOrder as $idx => $status) {
            $steps[] = [
                'label'   => $stepLabels[$status],
                'date'    => $stepDates[$status] ?? null,
                'done'    => $currentIdx !== false && $idx < $currentIdx,
                'current' => $currentIdx !== false && $idx === $currentIdx,
            ];
        }

        $spkFields = $this->resolveSpkFields($order);
        $majorityBahan = $spkFields['bahan'] ?? strtoupper(trim($order->designRequest?->material ?? '-'));
        $majorityKerah = $spkFields['kerah'] ?? strtoupper(trim($order->designRequest?->collar_style ?? '-'));
        $majorityPotongan = $spkFields['jenis_potongan'] ?? strtoupper(trim($order->designRequest?->jenis_potongan ?? '-'));
        $majorityLengan = $spkFields['lengan_jahitan'] ?? strtoupper(trim($order->designRequest?->lengan_jahitan ?? '-'));

        $itemDetails = [];
        if ($order->itemDetails && $order->itemDetails->isNotEmpty()) {
            foreach ($order->itemDetails as $detail) {
                // Determine deviations
                $diffs = [];

                $itemBahan = $detail->customizations['jenis_bahan'] ?? null;
                if ($itemBahan && strtoupper(trim($itemBahan)) !== $majorityBahan) {
                    $diffs[] = ucwords(strtolower(trim($itemBahan)));
                }

                $itemKerah = $detail->customizations['jenis_kerah'] ?? null;
                if ($itemKerah && strtoupper(trim($itemKerah)) !== $majorityKerah) {
                    $diffs[] = ucwords(strtolower(trim($itemKerah)));
                }

                $itemPotongan = $detail->customizations['jenis_pola'] ?? null;
                if ($itemPotongan && strtoupper(trim($itemPotongan)) !== $majorityPotongan) {
                    $diffs[] = ucwords(strtolower(trim($itemPotongan)));
                }

                $itemLengan = $detail->customizations['lengan'] ?? null;
                if ($itemLengan && strtoupper(trim($itemLengan)) !== $majorityLengan) {
                    $diffs[] = ucwords(strtolower(trim($itemLengan)));
                }

                foreach (\App\Models\Category::optionalAttributeIds() as $optAttrId) {
                    $optVal = $detail->customizations[$optAttrId] ?? null;
                    if ($optVal && trim($optVal) !== '' && trim($optVal) !== '-') {
                        $diffs[] = trim($optVal);
                    }
                }

                if ($detail->keterangan) {
                    $diffs[] = trim($detail->keterangan);
                }

                $keteranganStr = !empty($diffs) ? implode(', ', array_values(array_unique($diffs))) : '-';

                $itemDetails[] = [
                    'id'            => $detail->id,
                    'no_punggung'   => $detail->no_punggung,
                    'nama_punggung' => $detail->nama_punggung,
                    'model_lengan'  => $detail->model_lengan,
                    'size'          => $detail->size,
                    'keterangan'    => $detail->keterangan,
                    'keterangan_simple' => $keteranganStr,
                    'customizations'=> $detail->customizations ?? [],
                    'price'         => (float) ($detail->price ?? 0),
                ];
            }
        }

        $customizations = $order->designRequest?->customizations ?? [];
        if (isset($customizations['bahan'])) $customizations['bahan'] = $majorityBahan;
        if (isset($customizations['kerah'])) $customizations['kerah'] = $majorityKerah;
        if (isset($customizations['jenis_potongan'])) $customizations['jenis_potongan'] = $majorityPotongan;
        if (isset($customizations['lengan_jahitan'])) $customizations['lengan_jahitan'] = $majorityLengan;

        $deadlineDays = \App\Models\Setting::getDeadlineDaysForPriority($order->designRequest?->priority);

        $attributesSchema = [];
        if ($order->designRequest) {
            $merged = [];
            foreach (\App\Models\Category::all() as $cat) {
                foreach (($cat->attributes_schema ?? []) as $attr) {
                    if (!isset($merged[$attr['id']])) {
                        $merged[$attr['id']] = $attr;
                    }
                }
            }
            $attributesSchema = array_values($merged);
        }

        $order = [
            'order_id'      => $order->order_number,
            'last_update'   => $order->updated_at->format('j M Y, H:i'),
            'tanggal_masuk' => $order->created_at->format('j M Y'),
            'deadline'      => $order->created_at->copy()->addDays($deadlineDays)->format('j M Y'),
            'total_qty'     => $order->orderItems->sum('qty'),
            'customer'      => [
                'name'  => $order->user->name ?? '-',
                'email' => $order->user->email ?? '-',
                'phone' => $order->user->phone ?? '-',
            ],
            'product'       => [
                'type'  => $order->designRequest ? 'Jersey Custom' : 'Produk Katalog',
                'notes' => $order->designRequest?->additional_notes ?? $order->notes ?? '-',
                'team_name'      => $order->designRequest?->team_name ?? '-',
                'nama_artikel'   => $order->designRequest?->nama_artikel ?? '-',
                'nama_pemesan'   => $order->designRequest?->nama_pemesan ?? '-',
                'detail_sponsor' => $order->designRequest?->detail_sponsor ?? '-',
                'material'       => $majorityBahan,
                'collar_style'   => $majorityKerah,
                'jenis_potongan' => $majorityPotongan,
                'lengan_jahitan' => $majorityLengan,
                'priority'       => $order->designRequest?->priority ?? 'normal',
                'customizations' => $customizations,
            ],
            'sizes'         => $sizes,
            'item_details'  => $itemDetails,
            'design_files'  => $designFiles,
            'history_notes' => $historyNotes,
            'status_history' => $statusHistory,
            'payment'       => [
                'subtotal'          => (float) ($order->orderItems->sum('subtotal')),
                'biaya_prioritas'   => 0,
                'total'             => (float) ($order->payment?->amount ?? $order->total_price ?? 0),
                'dp_amount'         => $order->payment?->dp_amount ? (float) $order->payment->dp_amount : null,
                'method'            => $order->payment?->payment_method ?? '-',
                'status'            => $order->payment?->status === 'success' ? 'lunas' : 'pending',
                'payment_proof'     => $order->payment?->payment_proof ? asset('storage/' . $order->payment->payment_proof) : null,
                'payment_proof_name' => $order->payment?->payment_proof_name ?? null,
            ],
        ];



        return view('internal.detail-pesanan', compact('order', 'badgeType', 'badgeLabel', 'steps') + [
            'rawStatus' => $rawStatus,
            'attributesSchema' => $attributesSchema,
        ]);
    }

    public function assign(AssignOrderRequest $request, Order $order)
    {
        if ($order->assignee_id !== null) {
            return response()->json([
                'success' => false,
                'message' => 'Assignee sudah ditetapkan dan tidak dapat diubah.',
            ], 422);
        }

        if ($request->assignee_id) {
            $assignee = User::find($request->assignee_id);
            if (!$assignee || !$assignee->role || !in_array($assignee->role->name, ['Admin', 'Super Admin', 'Manager'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya admin yang dapat ditetapkan sebagai assignee.',
                ], 422);
            }
        }

        $order->update([
            'assignee_id' => $request->assignee_id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Assignee berhasil diperbarui.',
        ]);
    }

    /**
     * Allowed status transitions per role.
     */
    private function getAllowedTransitions(string $currentStatus, string $roleName): array
    {
        $transitions = [
            'menunggu_pembayaran' => [
                'dikonfirmasi' => ['Admin', 'Manager', 'Super Admin'],
                'dibatalkan'   => ['Admin', 'Manager', 'Super Admin'],
            ],
            'dikonfirmasi' => [
                'disetujui'  => ['Admin', 'Manager', 'Super Admin'],
                'dibatalkan' => ['Admin', 'Manager', 'Super Admin'],
            ],
            'disetujui' => [
                'di_design'  => ['Design'],
                'dibatalkan' => ['Admin', 'Manager', 'Super Admin'],
            ],
            'di_design' => [
                'menunggu_spk' => ['Design', 'Admin', 'Manager', 'Super Admin'],
                'dibatalkan'   => ['Admin', 'Manager', 'Super Admin'],
            ],
            'menunggu_spk' => [
                'siap_cetak' => ['Admin', 'Manager', 'Super Admin'],
                'dibatalkan' => ['Admin', 'Manager', 'Super Admin'],
            ],
            'siap_cetak' => [
                'dibatalkan'   => ['Admin', 'Manager', 'Super Admin'],
            ],
            'diproduksi' => [
                'selesai'    => ['Produksi'],
                'dibatalkan' => ['Admin', 'Manager', 'Super Admin'],
            ],
        ];

        // Dibatalkan dari status manapun — Admin / Super Admin
        if ($currentStatus !== 'dibatalkan' && in_array($roleName, ['Admin', 'Manager', 'Super Admin'])) {
            $transitions[$currentStatus]['dibatalkan'] = ['Admin', 'Manager', 'Super Admin'];
        }

        $allowed = [];
        if (isset($transitions[$currentStatus])) {
            foreach ($transitions[$currentStatus] as $nextStatus => $roles) {
                if (in_array($roleName, $roles)) {
                    $allowed[] = $nextStatus;
                }
            }
        }

        return $allowed;
    }

    /**
     * Map UI status codes to DB status codes.
     */
    private function toDbStatus(string $uiStatus): string
    {
        return match($uiStatus) {
            'menunggu_acc'        => 'dikonfirmasi',
            'tahap_desain'        => 'di_design',
            'tahap_produksi'      => 'siap_cetak',
            default               => $uiStatus,
        };
    }

    /**
     * Map DB status to label for history.
     */
    private function statusLabel(string $dbStatus): string
    {
        return match($dbStatus) {
            'menunggu_pembayaran' => 'Menunggu Pembayaran',
            'dikonfirmasi'        => 'Dikonfirmasi',
            'disetujui'           => 'Disetujui',
            'di_design'           => 'Di Design',
            'siap_cetak'          => 'Siap Cetak',
            'menunggu_spk'        => 'Menunggu SPK',
            'diproduksi'          => 'Diproduksi',
            'pelunasan'           => 'Pelunasan',
            'selesai'             => 'Selesai',
            'dibatalkan'          => 'Dibatalkan',
            default               => $dbStatus,
        };
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order)
    {
        $data = $request->validated();

        $user = auth()->user();
        $newDbStatus = $this->toDbStatus($data['status']);
        $allowed = $this->getAllowedTransitions($order->status, $user->role->name ?? '');

        if (!in_array($newDbStatus, $allowed)) {
            return response()->json([
                'success' => false,
                'message' => 'Transisi status tidak valid dari "' . $this->statusLabel($order->status) . '".',
            ], 422);
        }

        DB::transaction(function () use ($order, $newDbStatus, $data, $user) {
            $order->update(['status' => $newDbStatus]);

            if ($order->assignee_id === null && $user->isAdmin()) {
                $order->update(['assignee_id' => $user->id]);
            }

            $order->statusHistories()->create([
                'status'     => $newDbStatus,
                'changed_by' => $user->id,
                'notes'      => $data['notes'] ?? ('Status berubah menjadi ' . $this->statusLabel($newDbStatus)),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Auto chat to customer
            $chat = \App\Models\Chat::firstOrCreate([
                'order_id'    => $order->id,
                'customer_id' => $order->user_id,
            ]);

            if (!$chat->admin_id) {
                $chat->update(['admin_id' => $user->id]);
            }

            $chatMessage = match($newDbStatus) {
                'menunggu_pembayaran' => 'Pesanan ' . $order->order_number . ' telah divalidasi. Silakan lakukan pembayaran.',
                'disetujui'           => 'Pesanan ' . $order->order_number . ' telah disetujui dan akan dikerjakan oleh tim design.',
                'di_design'           => 'Pesanan ' . $order->order_number . ' sedang dikerjakan oleh tim design.',
                'siap_cetak'          => 'Pesanan ' . $order->order_number . ' sudah siap diproduksi.',
                'menunggu_spk'        => 'SPK untuk pesanan ' . $order->order_number . ' sedang disiapkan.',
                'diproduksi'          => 'Pesanan ' . $order->order_number . ' sedang dalam proses produksi.',
                'selesai'             => 'Pesanan ' . $order->order_number . ' telah selesai! Terima kasih.',
                'dibatalkan'          => 'Pesanan ' . $order->order_number . ' telah dibatalkan.',
                default               => 'Status pesanan ' . $order->order_number . ' telah diperbarui.',
            };

            \App\Models\ChatMessage::create([
                'chat_id'   => $chat->id,
                'sender_id' => $user->id,
                'message'   => $chatMessage,
            ]);

            // Send notification to customer
            $customerTitle = match($newDbStatus) {
                'menunggu_pembayaran' => 'Pesanan Divalidasi',
                'disetujui'           => 'Pesanan Disetujui',
                'di_design'           => 'Pesanan Masuk Tahap Desain',
                'siap_cetak'          => 'Siap Diproduksi',
                'menunggu_spk'        => 'SPK Sedang Disiapkan',
                'diproduksi'          => 'Pesanan Diproduksi',
                'selesai'             => 'Pesanan Selesai',
                'dibatalkan'          => 'Pesanan Dibatalkan',
                default               => 'Status Pesanan Diperbarui',
            };
            $customerMessage = match($newDbStatus) {
                'menunggu_pembayaran' => 'Pesanan Anda telah divalidasi. Silakan lakukan pembayaran.',
                'disetujui'           => 'Pesanan Anda telah disetujui dan akan dikerjakan oleh tim design.',
                'di_design'           => 'Pesanan Anda sedang dikerjakan oleh tim design.',
                'siap_cetak'          => 'Pesanan Anda sudah siap diproduksi.',
                'menunggu_spk'        => 'SPK untuk pesanan Anda sedang disiapkan. Akan segera masuk produksi.',
                'diproduksi'          => 'Pesanan Anda sedang dalam proses produksi.',
                'selesai'             => 'Pesanan Anda telah selesai! Terima kasih telah memesan di Novos.',
                'dibatalkan'          => 'Pesanan Anda telah dibatalkan.',
                default               => 'Status pesanan Anda telah diperbarui.',
            };
            Notification::sendToCustomer(
                $order->user_id,
                'order_status',
                $customerTitle,
                $customerMessage,
                [
                    'order_number' => $order->order_number,
                    'status' => $newDbStatus,
                ]
            );
        });

        Notification::sendToAllStaff(
            'status_update',
            'Status Diperbarui',
            "Status pesanan <strong>{$order->order_number}</strong> berubah menjadi <strong>{$this->statusLabel($newDbStatus)}</strong> oleh <strong>{$user->name}</strong>.",
            [
                'initials' => collect(explode(' ', $user->name))->map(fn($w) => substr($w, 0, 1))->take(2)->implode(''),
                'role' => $user->role->name,
                'role_initial' => substr($user->role->name, 0, 1),
                'role_color' => '#1a237e',
                'order_number' => $order->order_number,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Status pesanan berhasil diperbarui ke "' . $this->statusLabel($newDbStatus) . '".',
            'new_status' => $newDbStatus,
        ]);
    }

    public function updatePaymentStatus(Request $request, Order $order)
    {
        $request->validate([
            'status' => 'required|in:success,rejected',
            'notes'  => 'nullable|string|max:2000',
        ]);

        $newStatus = $request->status;
        $payment = $order->payment;

        if (!$payment) {
            $payment = $order->payment()->create([
                'amount'         => $order->total_price ?? 0,
                'status'         => 'pending',
                'payment_method' => 'manual_transfer',
                'notes'          => 'Pembayaran dicatat manual oleh admin.',
            ]);
        }

        if ($payment->status === 'success') {
            return response()->json([
                'success' => false,
                'message' => 'Pembayaran sudah lunas.',
            ], 422);
        }

        DB::transaction(function () use ($payment, $newStatus, $request, $order) {
            $payment->update([
                'status' => $newStatus,
                'paid_at' => $newStatus === 'success' ? now() : $payment->paid_at,
            ]);

            $historyStatus = $order->status;

            if ($newStatus === 'success' && $order->status === 'pelunasan') {
                $order->update(['status' => 'selesai']);
                $historyStatus = 'selesai';
            }

            $order->statusHistories()->create([
                'status'     => $historyStatus,
                'changed_by' => auth()->id(),
                'notes'      => $newStatus === 'success'
                    ? ($historyStatus === 'selesai' ? 'Pelunasan divalidasi, pesanan selesai.' : 'Pembayaran divalidasi (Lunas)')
                    : 'Pembayaran ditolak: ' . ($request->notes ?? '-'),
            ]);

            $chat = Chat::firstOrCreate([
                'order_id'    => $order->id,
                'customer_id' => $order->user_id,
            ]);

            $msg = $newStatus === 'success'
                ? 'Pembayaran untuk ' . $order->order_number . ' telah divalidasi. Terima kasih!'
                : 'Pembayaran untuk ' . $order->order_number . ' perlu diperbaiki. ' . ($request->notes ?? 'Silakan hubungi admin.');

            ChatMessage::create([
                'chat_id'   => $chat->id,
                'sender_id' => auth()->id(),
                'message'   => $msg,
            ]);
        });

        $title = $newStatus === 'success' ? 'Pembayaran Divalidasi' : 'Pembayaran Ditolak';
        $msg = $newStatus === 'success'
            ? ($order->status === 'selesai'
                ? 'Pelunasan pesanan ' . $order->order_number . ' telah divalidasi. Pesanan Anda telah selesai!'
                : 'Pembayaran pesanan ' . $order->order_number . ' telah divalidasi.')
            : 'Pembayaran pesanan ' . $order->order_number . ' ditolak. ' . ($request->notes ?? '');

        Notification::sendToCustomer(
            $order->user_id,
            'payment_status',
            $title,
            $msg,
            ['order_number' => $order->order_number]
        );

        return response()->json([
            'success' => true,
            'message' => 'Status pembayaran berhasil diperbarui.',
        ]);
    }

    public function updateDesignRequest(Request $request, Order $order)
    {
        $request->validate([
            'team_name'      => 'nullable|string|max:255',
            'nama_artikel'   => 'nullable|string|max:255',
            'nama_pemesan'   => 'nullable|string|max:255',
            'detail_sponsor' => 'nullable|string|max:500',
            'material'       => 'nullable|string|max:255',
            'collar_style'   => 'nullable|string|max:255',
            'jenis_potongan' => 'nullable|string|max:255',
            'lengan_jahitan' => 'nullable|string|max:255',
            'additional_notes' => 'nullable|string|max:5000',
            'priority'       => 'nullable|string|in:normal,express,super_express',
            'customizations' => 'nullable|array',
        ]);

        if (!$order->designRequest) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan ini tidak memiliki data desain.',
            ], 422);
        }

        $order->designRequest->update($request->only([
            'team_name', 'nama_artikel', 'nama_pemesan', 'detail_sponsor',
            'material', 'collar_style', 'jenis_potongan', 'lengan_jahitan',
            'additional_notes', 'priority', 'customizations',
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Data produk berhasil diperbarui.',
        ]);
    }

    /**
     * Get allowed next statuses for a given order and current user.
     * Used by the detail view to populate the dropdown.
     */
    public function allowedStatuses(Order $order)
    {
        $user = auth()->user();
        $allowed = $this->getAllowedTransitions($order->status, $user->role->name ?? '');

        $uiStatusMap = [
            'dikonfirmasi'      => 'menunggu_acc',
            'di_design'         => 'tahap_desain',
            'siap_cetak'        => 'tahap_produksi',
        ];

        $result = [];
        foreach ($allowed as $dbStatus) {
            $result[] = [
                'value' => $uiStatusMap[$dbStatus] ?? $dbStatus,
                'label' => $this->statusLabel($dbStatus),
                'db'    => $dbStatus,
            ];
        }

        return response()->json(['statuses' => $result]);
    }

    public function exportDaftarPesanan(Request $request)
    {
        $query = $this->buildFilteredQuery($request);
        $orders = $query->latest()->get();
        $statusMap = $this->getStatusMap();

        $filename = 'daftar-pesanan-' . now()->format('Ymd-His') . '.csv';
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($orders, $statusMap) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, ['Order ID', 'Customer', 'Produk', 'Qty', 'Total', 'Assignee', 'Prioritas', 'Status', 'Tanggal']);

            foreach ($orders as $order) {
                $produk = $order->designRequest
                    ? 'Jersey ' . $order->designRequest->team_name
                    : 'Jersey Custom';

                $assigneeName = $order->assignee ? $order->assignee->name : '-';

                $priorityLabel = match ($order->designRequest?->priority) {
                    'express'       => 'Express',
                    'super_express' => 'Super Express',
                    default         => 'Normal',
                };

                $statusLabelMap = [
                    'menunggu_pembayaran' => 'Menunggu Pembayaran',
                    'dikonfirmasi'       => 'Menunggu ACC',
                    'disetujui'          => 'Tahap Desain',
                    'di_design'          => 'Tahap Desain',
                    'siap_cetak'         => 'Siap Cetak',
                    'menunggu_spk'       => 'Menunggu SPK',
                    'diproduksi'         => 'Produksi',
                    'selesai'            => 'Selesai',
                    'dibatalkan'         => 'Dibatalkan',
                ];

                fputcsv($handle, [
                    $order->order_number,
                    $order->user->name ?? 'Unknown',
                    $produk,
                    $order->orderItems->sum('qty'),
                    (float) ($order->total_price ?? 0),
                    $assigneeName,
                    $priorityLabel,
                    $statusLabelMap[$order->status] ?? $order->status,
                    $order->created_at->format('d/m/Y'),
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportCsv(Order $order)
    {
        $order->load(['itemDetails', 'designRequest']);

        $filename = $order->order_number . '-detail-items.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($order) {
            $handle = fopen('php://output', 'w');

            // BOM for UTF-8
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // Header
            fputcsv($handle, ['No Punggung', 'Nama Punggung', 'Model Lengan', 'Size', 'Keterangan']);

            $spkFields = $this->resolveSpkFields($order);
            $majorityBahan = $spkFields['bahan'] ?? strtoupper(trim($order->designRequest?->material ?? '-'));
            $majorityKerah = $spkFields['kerah'] ?? strtoupper(trim($order->designRequest?->collar_style ?? '-'));
            $majorityPotongan = $spkFields['jenis_potongan'] ?? strtoupper(trim($order->designRequest?->jenis_potongan ?? '-'));
            $majorityLengan = $spkFields['lengan_jahitan'] ?? strtoupper(trim($order->designRequest?->lengan_jahitan ?? '-'));

            // Data
            if ($order->itemDetails && $order->itemDetails->isNotEmpty()) {
                foreach ($order->itemDetails as $detail) {
                    $diffs = [];

                    $itemBahan = $detail->customizations['jenis_bahan'] ?? null;
                    if ($itemBahan && strtoupper(trim($itemBahan)) !== $majorityBahan) {
                        $diffs[] = ucwords(strtolower(trim($itemBahan)));
                    }

                    $itemKerah = $detail->customizations['jenis_kerah'] ?? null;
                    if ($itemKerah && strtoupper(trim($itemKerah)) !== $majorityKerah) {
                        $diffs[] = ucwords(strtolower(trim($itemKerah)));
                    }

                    $itemPotongan = $detail->customizations['jenis_pola'] ?? null;
                    if ($itemPotongan && strtoupper(trim($itemPotongan)) !== $majorityPotongan) {
                        $diffs[] = ucwords(strtolower(trim($itemPotongan)));
                    }

                    $itemLengan = $detail->customizations['lengan'] ?? null;
                    if ($itemLengan && strtoupper(trim($itemLengan)) !== $majorityLengan) {
                        $diffs[] = ucwords(strtolower(trim($itemLengan)));
                    }

                    foreach (\App\Models\Category::optionalAttributeIds() as $optAttrId) {
                        $optVal = $detail->customizations[$optAttrId] ?? null;
                        if ($optVal && trim($optVal) !== '' && trim($optVal) !== '-') {
                            $diffs[] = trim($optVal);
                        }
                    }

                    if ($detail->keterangan) {
                        $diffs[] = trim($detail->keterangan);
                    }

                    $keteranganStr = !empty($diffs) ? implode(', ', array_values(array_unique($diffs))) : '-';

                    fputcsv($handle, [
                        $detail->no_punggung ?? '',
                        $detail->nama_punggung ?? '',
                        $detail->model_lengan ?? '',
                        $detail->size ?? '',
                        $keteranganStr,
                    ]);
                }
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportExcel(Order $order)
    {
        $order->load([
            'user',
            'orderItems',
            'itemDetails',
            'designRequest',
            'payment',
        ]);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('SPK - Detail Produk');

        // Enable default grid lines
        $sheet->setShowGridLines(true);

        // Styling helpers using fully qualified class names
        $styleHeader = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 12,
                'name' => 'Segoe UI',
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1A237E'], // Navy
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ];

        $styleSubHeader = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => '1A237E'],
                'size' => 10,
                'name' => 'Segoe UI',
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'E8EAF6'], // Soft Blue
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ];

        $styleLabel = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => '1A237E'],
                'size' => 9,
                'name' => 'Segoe UI',
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'F5F5F7'], // Soft Gray
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ];

        $styleValue = [
            'font' => [
                'size' => 9,
                'name' => 'Segoe UI',
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ];

        $styleCenter = [
            'font' => [
                'size' => 9,
                'name' => 'Segoe UI',
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ];

        $borderThin = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color' => ['rgb' => 'CBD5E1'], // Light Gray
                ],
            ],
        ];

        $borderBox = [
            'borders' => [
                'outline' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_MEDIUM,
                    'color' => ['rgb' => '1A237E'],
                ],
            ],
        ];

        // ── SEKTOR KIRI: TITLE SPK ──
        $sheet->setCellValue('A1', 'SURAT PERINTAH KERJA (SPK)');
        $sheet->mergeCells('A1:J1');
        $sheet->getStyle('A1:J1')->applyFromArray($styleHeader);
        $sheet->getRowDimension(1)->setRowHeight(30);

        $sheet->setCellValue('A2', 'No. Pesanan: ' . $order->order_number);
        $sheet->mergeCells('A2:J2');
        $sheet->getStyle('A2:J2')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 10,
                'name' => 'Segoe UI',
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '283593'], // Darker Blue
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(20);

        // Specs Fields mapping — tag-driven
        $spkFields1 = $this->resolveSpkFields($order);
        $deadlineDays = \App\Models\Setting::getDeadlineDaysForPriority($order->designRequest?->priority);

        $leftFields = [
            ['label1' => 'Jenis',            'val1' => $order->designRequest ? 'Jersey Custom' : 'Produk Katalog', 'label2' => 'Bahan',            'val2' => $spkFields1['bahan'] ?? ($order->designRequest?->material ?? '-')],
            ['label1' => 'Nama Tim',         'val1' => $order->designRequest?->team_name ?? '-',                   'label2' => 'Kerah',            'val2' => $spkFields1['kerah'] ?? ($order->designRequest?->collar_style ?? '-')],
            ['label1' => 'Nama Artikel',     'val1' => $order->designRequest?->nama_artikel ?? '-',                'label2' => 'Jenis Potongan',   'val2' => $spkFields1['jenis_potongan'] ?? ($order->designRequest?->jenis_potongan ?? '-')],
            ['label1' => 'Nama Pemesan',     'val1' => $order->designRequest?->nama_pemesan ?? '-',                'label2' => 'Lengan & Jahitan', 'val2' => $spkFields1['lengan_jahitan'] ?? ($order->designRequest?->lengan_jahitan ?? '-')],
            ['label1' => 'Detail Sponsor',   'val1' => $order->designRequest?->detail_sponsor ?? '-',              'label2' => 'Prioritas',        'val2' => $order->designRequest?->priority === 'express' ? 'Express' : ($order->designRequest?->priority === 'super_express' ? 'Super Express' : 'Normal')],
            ['label1' => 'Tanggal Masuk',    'val1' => $order->created_at->format('j M Y'),                        'label2' => 'Deadline',         'val2' => $order->created_at->copy()->addDays($deadlineDays)->format('j M Y')],
            ['label1' => 'Total Qty',        'val1' => $order->orderItems->sum('qty') . ' pcs',                    'label2' => '',                 'val2' => ''],
        ];

        // Render left fields
        // Layout:
        // Col A (Label 1), Col B:E (Value 1), Col F:G (Label 2), Col H:J (Value 2)
        $currentRow = 4;
        foreach ($leftFields as $rowPair) {
            // Field 1
            $sheet->setCellValue('A' . $currentRow, $rowPair['label1']);
            $sheet->getStyle('A' . $currentRow)->applyFromArray($styleLabel);

            $sheet->setCellValue('B' . $currentRow, $rowPair['val1']);
            $sheet->getStyle('B' . $currentRow)->applyFromArray($styleValue);

            // Field 2
            if ($rowPair['label2']) {
                $sheet->mergeCells('B' . $currentRow . ':E' . $currentRow);

                $sheet->setCellValue('F' . $currentRow, $rowPair['label2']);
                $sheet->mergeCells('F' . $currentRow . ':G' . $currentRow);
                $sheet->getStyle('F' . $currentRow . ':G' . $currentRow)->applyFromArray($styleLabel);

                $sheet->setCellValue('H' . $currentRow, $rowPair['val2']);
                $sheet->mergeCells('H' . $currentRow . ':J' . $currentRow);
                $sheet->getStyle('H' . $currentRow . ':J' . $currentRow)->applyFromArray($styleValue);
            } else {
                $sheet->mergeCells('B' . $currentRow . ':J' . $currentRow);
            }
            $sheet->getStyle('A' . $currentRow . ':J' . $currentRow)->applyFromArray($borderThin);
            $sheet->getRowDimension($currentRow)->setRowHeight(20);
            $currentRow++;
        }
        $sheet->getStyle('A4:J' . ($currentRow - 1))->applyFromArray($borderBox);

        // ── SIZING GRID SECTION ──
        $currentRow += 2;
        $sizingStartRow = $currentRow;
        $sheet->setCellValue('A' . $currentRow, 'RINCIAN TOTAL UKURAN');
        $sheet->mergeCells('A' . $currentRow . ':J' . $currentRow);
        $sheet->getStyle('A' . $currentRow . ':J' . $currentRow)->applyFromArray($styleHeader);
        $sheet->getRowDimension($currentRow)->setRowHeight(22);
        $currentRow++;

        // Parse Sizes from itemDetails
        $dewasaSizes = ['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL', '4XL', '6XL'];
        $anakSizes   = ['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL'];

        $sizingGrid = [
            'dewasa' => [
                'short' => array_fill_keys($dewasaSizes, 0),
                'long'  => array_fill_keys($dewasaSizes, 0),
            ],
            'anak' => [
                'short' => array_fill_keys($anakSizes, 0),
                'long'  => array_fill_keys($anakSizes, 0),
            ]
        ];

        // ── Build sleeve type lookup from system_tag ──
        $sleeveAttrIds = [];
        $sleeveOptionMap = [];
        foreach (\App\Models\Category::all() as $_cat) {
            foreach (($_cat->attributes_schema ?? []) as $_attr) {
                if (($_attr['system_tag'] ?? '') === 'is_sleeve_type') {
                    $sleeveAttrIds[] = $_attr['id'];
                    foreach (($_attr['options'] ?? []) as $_opt) {
                        if (!empty($_opt['sleeve'])) {
                            $sleeveOptionMap[$_attr['id']][$_opt['value']] = $_opt['sleeve'];
                        }
                    }
                }
            }
        }

        foreach ($order->itemDetails as $detail) {
            $sizeStr = strtoupper(trim($detail->size ?? ''));
            $modelLengan = strtolower(trim($detail->model_lengan ?? ''));
            $sleeveType = 'short';
            foreach ($sleeveAttrIds as $_aid) {
                $val = $detail->customizations[$_aid] ?? null;
                if ($val !== null && isset($sleeveOptionMap[$_aid][$val])) {
                    $sleeveType = $sleeveOptionMap[$_aid][$val];
                    break;
                }
            }
            if ($sleeveType === 'short' && str_contains($modelLengan, 'long')) {
                $sleeveType = 'long';
            }

            if (str_contains(strtolower($sizeStr), 'anak')) {
                $cleanSize = trim(str_replace('ANAK', '', $sizeStr));
                if ($cleanSize === 'XXL') $cleanSize = '2XL';
                if ($cleanSize === 'XXXL') $cleanSize = '3XL';

                if (array_key_exists($cleanSize, $sizingGrid['anak'][$sleeveType])) {
                    $sizingGrid['anak'][$sleeveType][$cleanSize]++;
                }
            } else {
                $cleanSize = $sizeStr;
                if ($cleanSize === 'XXL') $cleanSize = '2XL';
                if ($cleanSize === 'XXXL') $cleanSize = '3XL';

                if (array_key_exists($cleanSize, $sizingGrid['dewasa'][$sleeveType])) {
                    $sizingGrid['dewasa'][$sleeveType][$cleanSize]++;
                }
            }
        }

        // DEWASA
        $sheet->setCellValue('A' . $currentRow, 'DEWASA');
        $sheet->getStyle('A' . $currentRow)->applyFromArray($styleSubHeader);
        $colIdx = 'B';
        foreach ($dewasaSizes as $sz) {
            $sheet->setCellValue($colIdx . $currentRow, $sz);
            $sheet->getStyle($colIdx . $currentRow)->applyFromArray($styleSubHeader);
            $colIdx++;
        }
        $sheet->getRowDimension($currentRow)->setRowHeight(20);
        $currentRow++;

        $sheet->setCellValue('A' . $currentRow, 'Lengan Pendek');
        $sheet->getStyle('A' . $currentRow)->applyFromArray($styleLabel);
        $colIdx = 'B';
        foreach ($dewasaSizes as $sz) {
            $sheet->setCellValue($colIdx . $currentRow, $sizingGrid['dewasa']['short'][$sz]);
            $sheet->getStyle($colIdx . $currentRow)->applyFromArray($styleCenter);
            $colIdx++;
        }
        $sheet->getStyle('A' . $currentRow . ':J' . $currentRow)->applyFromArray($borderThin);
        $sheet->getRowDimension($currentRow)->setRowHeight(20);
        $currentRow++;

        $sheet->setCellValue('A' . $currentRow, 'Lengan Panjang');
        $sheet->getStyle('A' . $currentRow)->applyFromArray($styleLabel);
        $colIdx = 'B';
        foreach ($dewasaSizes as $sz) {
            $sheet->setCellValue($colIdx . $currentRow, $sizingGrid['dewasa']['long'][$sz]);
            $sheet->getStyle($colIdx . $currentRow)->applyFromArray($styleCenter);
            $colIdx++;
        }
        $sheet->getStyle('A' . $currentRow . ':J' . $currentRow)->applyFromArray($borderThin);
        $sheet->getRowDimension($currentRow)->setRowHeight(20);
        $currentRow++;

        // ANAK
        $currentRow++;
        $sheet->setCellValue('A' . $currentRow, 'ANAK');
        $sheet->getStyle('A' . $currentRow)->applyFromArray($styleSubHeader);
        $colIdx = 'B';
        foreach ($anakSizes as $sz) {
            $sheet->setCellValue($colIdx . $currentRow, $sz);
            $sheet->getStyle($colIdx . $currentRow)->applyFromArray($styleSubHeader);
            $colIdx++;
        }
        // Blank cells at the end of Anak sizes header (Columns I & J)
        $sheet->getStyle('I' . $currentRow . ':J' . $currentRow)->applyFromArray($styleSubHeader);
        $sheet->getRowDimension($currentRow)->setRowHeight(20);
        $currentRow++;

        $sheet->setCellValue('A' . $currentRow, 'Lengan Pendek');
        $sheet->getStyle('A' . $currentRow)->applyFromArray($styleLabel);
        $colIdx = 'B';
        foreach ($anakSizes as $sz) {
            $sheet->setCellValue($colIdx . $currentRow, $sizingGrid['anak']['short'][$sz]);
            $sheet->getStyle($colIdx . $currentRow)->applyFromArray($styleCenter);
            $colIdx++;
        }
        $sheet->getStyle('A' . $currentRow . ':J' . $currentRow)->applyFromArray($borderThin);
        $sheet->getRowDimension($currentRow)->setRowHeight(20);
        $currentRow++;

        $sheet->setCellValue('A' . $currentRow, 'Lengan Panjang');
        $sheet->getStyle('A' . $currentRow)->applyFromArray($styleLabel);
        $colIdx = 'B';
        foreach ($anakSizes as $sz) {
            $sheet->setCellValue($colIdx . $currentRow, $sizingGrid['anak']['long'][$sz]);
            $sheet->getStyle($colIdx . $currentRow)->applyFromArray($styleCenter);
            $colIdx++;
        }
        $sheet->getStyle('A' . $currentRow . ':J' . $currentRow)->applyFromArray($borderThin);
        $sheet->getRowDimension($currentRow)->setRowHeight(20);
        $currentRow++;
        $sheet->getStyle('A' . $sizingStartRow . ':J' . ($currentRow - 1))->applyFromArray($borderBox);


        // ── IMAGES BOX SECTION ──
        $logoPath = $order->designRequest?->logo;
        $designFiles = $order->designRequest?->design_files ?? [];
 
        $logoPaths = [];
        $refPaths = [];
 
        if ($designFiles) {
            foreach ($designFiles as $f) {
                $path = $f['path'] ?? null;
                if (!$path) continue;
 
                $role = $f['role'] ?? null;
                if ($role) {
                    if ($role === 'logo') {
                        $logoPaths[] = $path;
                    } else {
                        $refPaths[] = $path;
                    }
                } else {
                    // Fallback logic for old orders
                    if ($path === $logoPath) {
                        $logoPaths[] = $path;
                    } else {
                        $refPaths[] = $path;
                    }
                }
            }
        }
 
        // Fallback: If logoPaths is empty but logoPath is set, add it
        if (empty($logoPaths) && $logoPath) {
            $logoPaths[] = $logoPath;
        }
 
        if (!empty($logoPaths) || !empty($refPaths)) {
            $currentRow += 2;
            $sheet->setCellValue('A' . $currentRow, 'REFERENSI DESAIN & LOGO');
            $sheet->mergeCells('A' . $currentRow . ':J' . $currentRow);
            $sheet->getStyle('A' . $currentRow . ':J' . $currentRow)->applyFromArray($styleHeader);
            $sheet->getRowDimension($currentRow)->setRowHeight(22);
            $currentRow++;
 
            // Labels Row
            $labelRow = $currentRow;
            $sheet->setCellValue('A' . $labelRow, 'Logo Tim');
            $sheet->mergeCells('A' . $labelRow . ':D' . $labelRow);
            $sheet->getStyle('A' . $labelRow . ':D' . $labelRow)->applyFromArray($styleSubHeader);
 
            $sheet->setCellValue('F' . $labelRow, 'Referensi Desain');
            $sheet->mergeCells('F' . $labelRow . ':J' . $labelRow);
            $sheet->getStyle('F' . $labelRow . ':J' . $labelRow)->applyFromArray($styleSubHeader);
            $sheet->getRowDimension($labelRow)->setRowHeight(20);
            $currentRow++;
 
            // Image Box Row (11 rows height)
            $imageStartRow = $currentRow;
            $sheet->mergeCells('A' . $imageStartRow . ':D' . ($imageStartRow + 10));
            $sheet->getStyle('A' . $imageStartRow . ':D' . ($imageStartRow + 10))->applyFromArray($borderBox);
 
            $sheet->mergeCells('F' . $imageStartRow . ':J' . ($imageStartRow + 10));
            $sheet->getStyle('F' . $imageStartRow . ':J' . ($imageStartRow + 10))->applyFromArray($borderBox);
 
            for ($r = $imageStartRow; $r <= $imageStartRow + 10; $r++) {
                $sheet->getRowDimension($r)->setRowHeight(18);
            }
 
            // Draw Logo Tim inside A:D box
            $numLogos = count($logoPaths);
            if ($numLogos === 1) {
                $fullPath = storage_path('app/public/' . $logoPaths[0]);
                if (file_exists($fullPath)) {
                    try {
                        $drawing = new Drawing();
                        $drawing->setPath($fullPath);
                        $drawing->setHeight(160);
                        $drawing->setCoordinates('B' . ($imageStartRow + 1)); // center in A:D
                        $drawing->setWorksheet($sheet);
                    } catch (\Exception $e) {}
                }
            } elseif ($numLogos === 2) {
                $coords = ['A', 'C'];
                foreach ($logoPaths as $idx => $path) {
                    if ($idx >= 2) break;
                    $fullPath = storage_path('app/public/' . $path);
                    if (file_exists($fullPath)) {
                        try {
                            $drawing = new Drawing();
                            $drawing->setPath($fullPath);
                            $drawing->setHeight(150);
                            $drawing->setCoordinates($coords[$idx] . ($imageStartRow + 1));
                            $drawing->setWorksheet($sheet);
                        } catch (\Exception $e) {}
                    }
                }
            } elseif ($numLogos >= 3) {
                $coords = ['A', 'B', 'C'];
                $maxHeight = ($numLogos === 3) ? 120 : 100;
                foreach ($logoPaths as $idx => $path) {
                    if ($idx >= 3) break;
                    $fullPath = storage_path('app/public/' . $path);
                    if (file_exists($fullPath)) {
                        try {
                            $drawing = new Drawing();
                            $drawing->setPath($fullPath);
                            $drawing->setHeight($maxHeight);
                            $drawing->setCoordinates($coords[$idx] . ($imageStartRow + 2));
                            $drawing->setWorksheet($sheet);
                        } catch (\Exception $e) {}
                    }
                }
            }
 
            // Draw Referensi Desain inside F:J box
            $numRefs = count($refPaths);
            if ($numRefs === 1) {
                $fullPath = storage_path('app/public/' . $refPaths[0]);
                if (file_exists($fullPath)) {
                    try {
                        $drawing = new Drawing();
                        $drawing->setPath($fullPath);
                        $drawing->setHeight(160);
                        $drawing->setCoordinates('H' . ($imageStartRow + 1)); // center in F:J (column H)
                        $drawing->setWorksheet($sheet);
                    } catch (\Exception $e) {}
                }
            } elseif ($numRefs === 2) {
                $coords = ['F', 'I'];
                foreach ($refPaths as $idx => $path) {
                    if ($idx >= 2) break;
                    $fullPath = storage_path('app/public/' . $path);
                    if (file_exists($fullPath)) {
                        try {
                            $drawing = new Drawing();
                            $drawing->setPath($fullPath);
                            $drawing->setHeight(150);
                            $drawing->setCoordinates($coords[$idx] . ($imageStartRow + 1));
                            $drawing->setWorksheet($sheet);
                        } catch (\Exception $e) {}
                    }
                }
            } elseif ($numRefs >= 3) {
                $coords = ['F', 'H', 'J'];
                $maxHeight = ($numRefs === 3) ? 120 : 100;
                foreach ($refPaths as $idx => $path) {
                    if ($idx >= 3) break;
                    $fullPath = storage_path('app/public/' . $path);
                    if (file_exists($fullPath)) {
                        try {
                            $drawing = new Drawing();
                            $drawing->setPath($fullPath);
                            $drawing->setHeight($maxHeight);
                            $drawing->setCoordinates($coords[$idx] . ($imageStartRow + 2));
                            $drawing->setWorksheet($sheet);
                        } catch (\Exception $e) {}
                    }
                }
            }
 
            $currentRow = $imageStartRow + 11;
        }
        $leftMaxRow = $currentRow;

        // ── SEKTOR KANAN: DETAIL DATA PESANAN (DAFTAR PEMAIN) ──
        $sheet->setCellValue('L1', 'DETAIL DATA PESANAN');
        $sheet->mergeCells('L1:P1');
        $sheet->getStyle('L1:P1')->applyFromArray($styleHeader);
        $sheet->getRowDimension(1)->setRowHeight(30);

        $sheet->setCellValue('L2', 'Tabel Rincian Jersey & Nama Punggung');
        $sheet->mergeCells('L2:P2');
        $sheet->getStyle('L2:P2')->applyFromArray([
            'font' => [
                'italic' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 9,
                'name' => 'Segoe UI',
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '283593'],
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(20);

        // Player table headers
        $sheet->setCellValue('L4', 'No');
        $sheet->setCellValue('M4', 'Nama Punggung');
        $sheet->setCellValue('N4', 'No Punggung');
        $sheet->setCellValue('O4', 'Size');
        $sheet->setCellValue('P4', 'Keterangan');
        $sheet->getStyle('L4:P4')->applyFromArray($styleSubHeader);
        $sheet->getStyle('L4:P4')->applyFromArray($borderThin);
        $sheet->getRowDimension(4)->setRowHeight(20);

        $spkFields = $this->resolveSpkFields($order);
        $majorityBahan = $spkFields['bahan'] ?? strtoupper(trim($order->designRequest?->material ?? '-'));
        $majorityKerah = $spkFields['kerah'] ?? strtoupper(trim($order->designRequest?->collar_style ?? '-'));
        $majorityPotongan = $spkFields['jenis_potongan'] ?? strtoupper(trim($order->designRequest?->jenis_potongan ?? '-'));
        $majorityLengan = $spkFields['lengan_jahitan'] ?? strtoupper(trim($order->designRequest?->lengan_jahitan ?? '-'));

        $rightRow = 5;
        if ($order->itemDetails && $order->itemDetails->isNotEmpty()) {
            foreach ($order->itemDetails as $index => $detail) {
                $diffs = [];

                $itemBahan = $detail->customizations['jenis_bahan'] ?? null;
                if ($itemBahan && strtoupper(trim($itemBahan)) !== $majorityBahan) {
                    $diffs[] = ucwords(strtolower(trim($itemBahan)));
                }

                $itemKerah = $detail->customizations['jenis_kerah'] ?? null;
                if ($itemKerah && strtoupper(trim($itemKerah)) !== $majorityKerah) {
                    $diffs[] = ucwords(strtolower(trim($itemKerah)));
                }

                $itemPotongan = $detail->customizations['jenis_pola'] ?? null;
                if ($itemPotongan && strtoupper(trim($itemPotongan)) !== $majorityPotongan) {
                    $diffs[] = ucwords(strtolower(trim($itemPotongan)));
                }

                $itemLengan = $detail->customizations['lengan'] ?? null;
                if ($itemLengan && strtoupper(trim($itemLengan)) !== $majorityLengan) {
                    $diffs[] = ucwords(strtolower(trim($itemLengan)));
                }

                foreach (\App\Models\Category::optionalAttributeIds() as $optAttrId) {
                    $optVal = $detail->customizations[$optAttrId] ?? null;
                    if ($optVal && trim($optVal) !== '' && trim($optVal) !== '-') {
                        $diffs[] = trim($optVal);
                    }
                }

                if ($detail->keterangan) {
                    $diffs[] = trim($detail->keterangan);
                }

                $keteranganStr = !empty($diffs) ? implode(', ', array_values(array_unique($diffs))) : '-';

                $sheet->setCellValue('L' . $rightRow, $index + 1);
                $sheet->getStyle('L' . $rightRow)->applyFromArray($styleCenter);

                $sheet->setCellValue('M' . $rightRow, $detail->nama_punggung ?? '-');
                $sheet->getStyle('M' . $rightRow)->applyFromArray($styleValue);

                $sheet->setCellValue('N' . $rightRow, $detail->no_punggung ?? '-');
                $sheet->getStyle('N' . $rightRow)->applyFromArray($styleCenter);

                $sheet->setCellValue('O' . $rightRow, $detail->size ?? '-');
                $sheet->getStyle('O' . $rightRow)->applyFromArray($styleCenter);

                $sheet->setCellValue('P' . $rightRow, $keteranganStr);
                $sheet->getStyle('P' . $rightRow)->applyFromArray($styleValue);

                $sheet->getStyle('L' . $rightRow . ':P' . $rightRow)->applyFromArray($borderThin);
                $sheet->getRowDimension($rightRow)->setRowHeight(18);
                $rightRow++;
            }
        } else {
            $sheet->setCellValue('L' . $rightRow, 'Tidak ada data item pesanan.');
            $sheet->mergeCells('L' . $rightRow . ':P' . $rightRow);
            $sheet->getStyle('L' . $rightRow)->applyFromArray($styleValue);
            $sheet->getStyle('L' . $rightRow . ':P' . $rightRow)->applyFromArray($borderThin);
            $sheet->getRowDimension($rightRow)->setRowHeight(20);
            $rightRow++;
        }
        $sheet->getStyle('L4:P' . ($rightRow - 1))->applyFromArray($borderBox);

        // ── VALIDASI PRODUKSI SECTION ──
        $maxRow = max($leftMaxRow, $rightRow) + 3;

        $sheet->setCellValue('A' . $maxRow, 'DESAINER');
        $sheet->mergeCells('A' . $maxRow . ':C' . $maxRow);
        $sheet->getStyle('A' . $maxRow . ':C' . $maxRow)->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'name' => 'Segoe UI', 'color' => ['rgb' => '1A237E']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
        ]);

        $sheet->setCellValue('E' . $maxRow, 'DIVISI I (POTONG/PRINT)');
        $sheet->mergeCells('E' . $maxRow . ':G' . $maxRow);
        $sheet->getStyle('E' . $maxRow . ':G' . $maxRow)->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'name' => 'Segoe UI', 'color' => ['rgb' => '1A237E']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
        ]);

        $sheet->setCellValue('H' . $maxRow, 'DIVISI II (SEWING/QC)');
        $sheet->mergeCells('H' . $maxRow . ':J' . $maxRow);
        $sheet->getStyle('H' . $maxRow . ':J' . $maxRow)->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'name' => 'Segoe UI', 'color' => ['rgb' => '1A237E']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
        ]);

        $maxRow4 = $maxRow + 4;
        $sheet->setCellValue('A' . $maxRow4, '(...................................)');
        $sheet->mergeCells('A' . $maxRow4 . ':C' . $maxRow4);
        $sheet->getStyle('A' . $maxRow4 . ':C' . $maxRow4)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('E' . $maxRow4, '(...................................)');
        $sheet->mergeCells('E' . $maxRow4 . ':G' . $maxRow4);
        $sheet->getStyle('E' . $maxRow4 . ':G' . $maxRow4)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('H' . $maxRow4, '(...................................)');
        $sheet->mergeCells('H' . $maxRow4 . ':J' . $maxRow4);
        $sheet->getStyle('H' . $maxRow4 . ':J' . $maxRow4)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        // ── Column Widths Configuration ──
        $sheet->getColumnDimension('A')->setWidth(18); // fits "Lengan Panjang/Pendek"
        foreach (range('B', 'J') as $col) {
            $sheet->getColumnDimension($col)->setWidth(8); // compact sizing grid columns
        }
        $sheet->getColumnDimension('K')->setWidth(4); // separator column

        // Auto-fit player table columns on the right (L to P)
        foreach (['L', 'M', 'N', 'O', 'P'] as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $filename = $order->order_number . '-detail-pesanan.xlsx';



        // Default mode: download
        $tempFile = tempnam(sys_get_temp_dir(), 'export');
        $writer->save($tempFile);

        return response()->download($tempFile, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function exportSpk(Order $order)
    {
        $order->load([
            'user',
            'orderItems',
            'itemDetails',
            'designRequest',
        ]);

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();

        // ── Styling helpers ──
        $navy       = '1A237E';
        $darkerNavy = '283593';
        $labelBg    = 'F5F5F7';
        $sectionBg  = 'DAE3F3';
        $gridBg     = 'F2F2F2';

        $fontSegoe  = 'Segoe UI';
        $fontCalibri = 'Calibri';

        $styleHdr = [
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 14, 'name' => $fontSegoe],
            'fill'      => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => $navy]],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ];
        $styleSub = [
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 12, 'name' => $fontSegoe],
            'fill'      => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => $darkerNavy]],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ];
        $styleLbl = [
            'font'      => ['bold' => true, 'color' => ['rgb' => $navy], 'size' => 10, 'name' => $fontSegoe],
            'fill'      => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => $labelBg]],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ];
        $styleVal = [
            'font'      => ['size' => 10, 'name' => $fontSegoe],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ];
        $styleValLeft = [
            'font'      => ['size' => 10, 'name' => $fontSegoe],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ];

        // Pre-combined border arrays (top+bottom+left sides as needed)
        $BORDER_MEDIUM = \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_MEDIUM;
        $BORDER_THIN   = \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN;
        $BLACK = ['rgb' => '000000'];

        $bdrFirstT     = ['borders' => ['top'   => ['borderStyle' => $BORDER_MEDIUM, 'color' => $BLACK]]];
        $bdrFirstTL    = ['borders' => ['top'   => ['borderStyle' => $BORDER_MEDIUM, 'color' => $BLACK],
                                        'left'  => ['borderStyle' => $BORDER_MEDIUM, 'color' => $BLACK]]];
        $bdrRowT       = ['borders' => ['top'   => ['borderStyle' => $BORDER_THIN,   'color' => $BLACK]]];
        $bdrRowTL      = ['borders' => ['top'   => ['borderStyle' => $BORDER_THIN,   'color' => $BLACK],
                                        'left'  => ['borderStyle' => $BORDER_MEDIUM, 'color' => $BLACK]]];
        $bdrLastTB     = ['borders' => ['top'   => ['borderStyle' => $BORDER_THIN,   'color' => $BLACK],
                                        'bottom'=> ['borderStyle' => $BORDER_MEDIUM, 'color' => $BLACK]]];
        $bdrLastTLB    = ['borders' => ['top'   => ['borderStyle' => $BORDER_THIN,   'color' => $BLACK],
                                        'bottom'=> ['borderStyle' => $BORDER_MEDIUM, 'color' => $BLACK],
                                        'left'  => ['borderStyle' => $BORDER_MEDIUM, 'color' => $BLACK]]];
        $bdrLeftOnly   = ['borders' => ['left'  => ['borderStyle' => $BORDER_MEDIUM, 'color' => $BLACK]]];
        $bdrTopBottomM = ['borders' => ['top'   => ['borderStyle' => $BORDER_MEDIUM, 'color' => $BLACK],
                                        'bottom'=> ['borderStyle' => $BORDER_MEDIUM, 'color' => $BLACK]]];
        $bdrTBMLeft    = ['borders' => ['top'   => ['borderStyle' => $BORDER_MEDIUM, 'color' => $BLACK],
                                        'bottom'=> ['borderStyle' => $BORDER_MEDIUM, 'color' => $BLACK],
                                        'left'  => ['borderStyle' => $BORDER_MEDIUM, 'color' => $BLACK]]];
        $bdrThinTop    = ['borders' => ['top'   => ['borderStyle' => $BORDER_THIN,   'color' => $BLACK]]];
        $bdrThinTopL   = ['borders' => ['top'   => ['borderStyle' => $BORDER_THIN,   'color' => $BLACK],
                                        'left'  => ['borderStyle' => $BORDER_MEDIUM, 'color' => $BLACK]]];
        $bdrBottomM    = ['borders' => ['bottom'=> ['borderStyle' => $BORDER_MEDIUM, 'color' => $BLACK]]];
        $bdrOutline    = ['borders' => ['outline'=> ['borderStyle' => $BORDER_MEDIUM, 'color' => $BLACK]]];
        $bdrThinAll    = ['borders' => ['allBorders' => ['borderStyle' => $BORDER_THIN,  'color' => $BLACK]]];

        $designFiles = $order->designRequest?->design_files ?? [];
        $deadlineDays = \App\Models\Setting::getDeadlineDaysForPriority($order->designRequest?->priority);

        $spkFields2 = $this->resolveSpkFields($order);
        $majorityBahan = $spkFields2['bahan'] ?? strtoupper(trim($order->designRequest?->material ?? '-'));
        $majorityKerah = $spkFields2['kerah'] ?? strtoupper(trim($order->designRequest?->collar_style ?? '-'));
        $majorityPotongan = $spkFields2['jenis_potongan'] ?? strtoupper(trim($order->designRequest?->jenis_potongan ?? '-'));
        $majorityLengan = $spkFields2['lengan_jahitan'] ?? strtoupper(trim($order->designRequest?->lengan_jahitan ?? '-'));

        // ═══════════════════════════════════════════════════════════════
        // SHEET 1 — "depan"  (Portrait A4)
        // ═══════════════════════════════════════════════════════════════
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('depan');
        $sheet->getPageSetup()
            ->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_PORTRAIT)
            ->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4);
        $sheet->setShowGridLines(false);
        $sheet->getColumnDimension('A')->setWidth(9.22);

        // Apply targeted thin borders only to the tables/grids
        $sheet->getStyle('A3:J9')->applyFromArray($bdrThinAll);
        $sheet->getStyle('A11:J16')->applyFromArray($bdrOutline);
        $sheet->getStyle('A18:J28')->applyFromArray($bdrThinAll);

        // ── Row 1: Title ──
        $sheet->setCellValue('A1', 'SURAT PERINTAH KERJA (SPK)');
        $sheet->mergeCells('A1:J1');
        $sheet->getStyle('A1:J1')->applyFromArray($styleHdr);
        $sheet->getRowDimension(1)->setRowHeight(24);

        // ── Row 2: Order number ──
        $sheet->setCellValue('A2', 'No. Pesanan: ' . $order->order_number);
        $sheet->mergeCells('A2:J2');
        $sheet->getStyle('A2:J2')->applyFromArray($styleSub);
        $sheet->getRowDimension(2)->setRowHeight(18);

        // ── Rows 3-8: Specs grid ──
        $specs = [
            ['Jenis',            'Jersey Custom',                                                'Bahan',            $majorityBahan],
            ['Nama Tim',         $order->designRequest?->team_name ?? '-',                        'Kerah',            $majorityKerah],
            ['Nama Artikel',     $order->designRequest?->nama_artikel ?? '-',                     'Jenis Potongan',   $majorityPotongan],
            ['Nama Pemesan',     $order->designRequest?->nama_pemesan ?? $order->user?->name ?? '-', 'Lengan & Jahitan', $majorityLengan],
            ['Detail Sponsor',   $order->designRequest?->detail_sponsor ?? '-',                   'Prioritas',        ucfirst($order->designRequest?->priority ?? 'Normal')],
            ['Tanggal Masuk',    $order->created_at->format('d M Y'),                              'Deadline',         $order->created_at->addDays($deadlineDays)->format('d M Y')],
        ];

        for ($i = 0; $i < count($specs); $i++) {
            $r = 3 + $i;
            list($lbl1, $val1, $lbl2, $val2) = $specs[$i];

            // Left label (A:B)
            $sheet->setCellValue('A' . $r, $lbl1);
            $sheet->mergeCells('A' . $r . ':B' . $r);
            $sheet->getStyle('A' . $r . ':B' . $r)->applyFromArray($styleLbl);

            // Left value (C:E)
            $sheet->setCellValue('C' . $r, $val1);
            $sheet->mergeCells('C' . $r . ':E' . $r);
            $sheet->getStyle('C' . $r . ':E' . $r)->applyFromArray($styleValLeft);

            // Right label (F:G)
            $sheet->setCellValue('F' . $r, $lbl2);
            $sheet->mergeCells('F' . $r . ':G' . $r);
            $sheet->getStyle('F' . $r . ':G' . $r)->applyFromArray($styleLbl);

            // Right value (H:J)
            $sheet->setCellValue('H' . $r, $val2);
            $sheet->mergeCells('H' . $r . ':J' . $r);
            $sheet->getStyle('H' . $r . ':J' . $r)->applyFromArray($styleValLeft);

            // Borders
            if ($i === 0) {
                $sheet->getStyle('A' . $r . ':B' . $r)->applyFromArray($bdrFirstTL);
                $sheet->getStyle('C' . $r . ':E' . $r)->applyFromArray($bdrFirstT);
                $sheet->getStyle('F' . $r . ':G' . $r)->applyFromArray($bdrFirstT);
                $sheet->getStyle('H' . $r . ':J' . $r)->applyFromArray($bdrFirstT);
            } else {
                $sheet->getStyle('A' . $r . ':B' . $r)->applyFromArray($bdrRowTL);
                $sheet->getStyle('C' . $r . ':E' . $r)->applyFromArray($bdrRowT);
                $sheet->getStyle('F' . $r . ':G' . $r)->applyFromArray($bdrRowT);
                $sheet->getStyle('H' . $r . ':J' . $r)->applyFromArray($bdrRowT);
            }

            $sheet->getRowDimension($r)->setRowHeight(18);
        }

        // ── Row 9: Total Qty ──
        $totalQty = $order->orderItems->sum('qty') . ' pcs';
        $sheet->setCellValue('A9', 'Total Qty');
        $sheet->mergeCells('A9:B9');
        $sheet->getStyle('A9:B9')->applyFromArray($styleLbl + $bdrRowTL);

        $sheet->setCellValue('C9', $totalQty);
        $sheet->mergeCells('C9:E9');
        $sheet->getStyle('C9:E9')->applyFromArray($styleValLeft + $bdrRowT);

        // Blank space on right to complete specs outline
        $sheet->mergeCells('F9:J9');
        $sheet->getStyle('F9:J9')->applyFromArray($styleLbl + [
            'borders' => [
                'top'   => ['borderStyle' => $BORDER_THIN,   'color' => $BLACK],
                'left'  => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_NONE],
                'right' => ['borderStyle' => $BORDER_MEDIUM, 'color' => $BLACK],
            ]
        ]);

        $sheet->getStyle('A9')->applyFromArray($bdrBottomM);
        $sheet->getStyle('B9:J9')->applyFromArray($bdrBottomM);
        $sheet->getRowDimension(9)->setRowHeight(18);

        // ── Row 10: Keterangan Header ──
        $sheet->setCellValue('A10', 'Keterangan');
        $sheet->mergeCells('A10:J10');
        $sheet->getStyle('A10:J10')->applyFromArray($styleSub + $bdrThinTopL);
        $sheet->getRowDimension(10)->setRowHeight(18);

        // ── Rows 11-16: Empty Keterangan area (6 rows) ──
        $sheet->mergeCells('A11:J16');
        $sheet->getStyle('A11:J16')->applyFromArray($bdrLeftOnly);
        for ($r = 11; $r <= 16; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(18);
        }

        // ── Row 17: RINCIAN TOTAL UKURAN Header ──
        $sheet->setCellValue('A17', 'RINCIAN TOTAL UKURAN');
        $sheet->mergeCells('A17:J17');
        $sheet->getStyle('A17:J17')->applyFromArray($styleHdr + $bdrTBMLeft);
        $sheet->getRowDimension(17)->setRowHeight(18);

        // ── Build sizing data ──
        $dewasaSizes = ['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL', '4XL', '6XL'];
        $anakSizes   = ['KIDS_S', 'KIDS_M', 'KIDS_L', 'KIDS_XL', 'KIDS_XXL', 'KIDS_XXXL'];

        $grid = ['dewasa' => ['short' => [], 'long' => []], 'anak' => ['short' => [], 'long' => []]];
        foreach (['dewasa', 'anak'] as $g) {
            $list = ($g === 'dewasa') ? $dewasaSizes : $anakSizes;
            foreach ($list as $sz) { $grid[$g]['short'][$sz] = 0; $grid[$g]['long'][$sz] = 0; }
        }

        // ── Build sleeve type lookup from system_tag ──
        $sleeveAttrIds2 = [];
        $sleeveOptionMap2 = [];
        foreach (\App\Models\Category::all() as $_cat) {
            foreach (($_cat->attributes_schema ?? []) as $_attr) {
                if (($_attr['system_tag'] ?? '') === 'is_sleeve_type') {
                    $sleeveAttrIds2[] = $_attr['id'];
                    foreach (($_attr['options'] ?? []) as $_opt) {
                        if (!empty($_opt['sleeve'])) {
                            $sleeveOptionMap2[$_attr['id']][$_opt['value']] = $_opt['sleeve'];
                        }
                    }
                }
            }
        }

        foreach ($order->itemDetails as $detail) {
            $sz = strtoupper(trim($detail->size ?? ''));
            $sleeveType = 'short';
            foreach ($sleeveAttrIds2 as $_aid) {
                $val = $detail->customizations[$_aid] ?? null;
                if ($val !== null && isset($sleeveOptionMap2[$_aid][$val])) {
                    $sleeveType = $sleeveOptionMap2[$_aid][$val];
                    break;
                }
            }
            if ($sleeveType === 'short' && str_contains($sz, 'PANJANG')) {
                $sleeveType = 'long';
                $sz = trim(str_replace(['LENGAN PANJANG', 'PANJANG'], '', $sz));
            }
            $model = $sleeveType;
            if (in_array($sz, $dewasaSizes)) {
                $grid['dewasa'][$model][$sz] += 1;
            } elseif (in_array($sz, $anakSizes)) {
                $grid['anak'][$model][$sz] += 1;
            } elseif (in_array('KIDS_' . $sz, $anakSizes)) {
                $grid['anak'][$model]['KIDS_' . $sz] += 1;
            } elseif ($sz === 'XXL') {
                $grid['dewasa'][$model]['2XL'] += 1;
            } elseif ($sz === 'XXXL') {
                $grid['dewasa'][$model]['3XL'] += 1;
            }
        }

        // ── Row 18: DEWASA | ANAK headers ──
        $styleSectionHdr = [
            'font'      => ['bold' => true, 'size' => 11, 'name' => $fontCalibri],
            'fill'      => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => $sectionBg]],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ];
        $styleGridHdr = [
            'font'      => ['bold' => true, 'size' => 11, 'name' => $fontCalibri],
            'fill'      => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => $gridBg]],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ];
        $styleSizeLbl = [
            'font'      => ['bold' => true, 'color' => ['rgb' => $navy], 'size' => 10, 'name' => $fontSegoe],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ];
        $styleGridVal = [
            'font'      => ['size' => 10, 'name' => $fontSegoe],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ];

        // Row 18
        $sheet->setCellValue('A18', 'DEWASA');
        $sheet->mergeCells('A18:E18');
        $sheet->getStyle('A18:E18')->applyFromArray($styleSectionHdr + $bdrTBMLeft);
        $sheet->setCellValue('F18', 'ANAK');
        $sheet->mergeCells('F18:J18');
        $sheet->getStyle('F18:J18')->applyFromArray($styleSectionHdr + $bdrTopBottomM);
        $sheet->getRowDimension(18)->setRowHeight(18);

        // Row 19: column headers
        $colHeaders = ['SIZE', 'PENDEK', 'PANJANG', 'KET'];
        $dewasaCols = ['A', 'B', 'C', 'D'];
        $anakCols   = ['F', 'G', 'H', 'I'];

        // Dewasa headers (A-D)
        foreach ($colHeaders as $ci => $ch) {
            $col = $dewasaCols[$ci];
            $sheet->setCellValue($col . '19', $ch);
            if ($ci === 3) { // KET merges D:E
                $sheet->mergeCells('D19:E19');
                $sheet->getStyle('D19:E19')->applyFromArray($styleGridHdr + $bdrTopBottomM);
            } else {
                $sheet->getStyle($col . '19')->applyFromArray($styleGridHdr);
            }
        }
        // Anak headers (F-I)
        foreach ($colHeaders as $ci => $ch) {
            $col = $anakCols[$ci];
            $sheet->setCellValue($col . '19', $ch);
            if ($ci === 3) { // KET merges I:J
                $sheet->mergeCells('I19:J19');
                $sheet->getStyle('I19:J19')->applyFromArray($styleGridHdr);
            } else {
                $sheet->getStyle($col . '19')->applyFromArray($styleGridHdr);
            }
        }
        // Borders for header row
        $sheet->getStyle('A19:B19')->applyFromArray($bdrTBMLeft);
        $sheet->getStyle('C19:E19')->applyFromArray($bdrTopBottomM);
        $sheet->getStyle('F19:G19')->applyFromArray($bdrTopBottomM);
        $sheet->getStyle('H19:J19')->applyFromArray($bdrTopBottomM);
        $sheet->getRowDimension(19)->setRowHeight(18);

        // ── Rows 20-28: Sizing Grid Data ──
        $dewasaRowMap = [
            20 => ['XS', 'XS'],
            21 => ['S', 'S'],
            22 => ['M', 'M'],
            23 => ['L', 'L'],
            24 => ['XL', 'XL'],
            25 => ['2XL', '2XL'],
            26 => ['3XL', '3XL'],
            27 => ['4XL', '4XL'],
            28 => ['6XL', '6XL'],
        ];
        $anakRowMap   = [
            20 => ['S',   'KIDS_S'],
            21 => ['M',   'KIDS_M'],
            22 => ['L',   'KIDS_L'],
            23 => ['XL',  'KIDS_XL'],
            24 => ['2XL', 'KIDS_XXL'],
            25 => ['3XL', 'KIDS_XXXL'],
        ];

        // Render Dewasa (always 9 rows)
        foreach ($dewasaRowMap as $r => [$label, $key]) {
            $isAlt = $r % 2 === 1;
            $bg = $isAlt ? ['fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => $gridBg]]] : [];

            $sheet->setCellValue('A' . $r, $label);
            $sheet->getStyle('A' . $r)->applyFromArray($styleSizeLbl + $bg + $bdrThinTopL);

            $sheet->setCellValue('B' . $r, $grid['dewasa']['short'][$key] ?: '');
            $sheet->getStyle('B' . $r)->applyFromArray($styleGridVal + $bg + $bdrThinTop);

            $sheet->setCellValue('C' . $r, $grid['dewasa']['long'][$key] ?: '');
            $sheet->getStyle('C' . $r)->applyFromArray($styleGridVal + $bg + $bdrThinTop);

            $sheet->mergeCells('D' . $r . ':E' . $r);
            $sheet->getStyle('D' . $r . ':E' . $r)->applyFromArray($styleGridVal + $bg + $bdrThinTop);

            $sheet->getRowDimension($r)->setRowHeight(18);

            if ($r === 28) {
                $sheet->getStyle('A' . $r)->applyFromArray($bdrBottomM);
                $sheet->getStyle('B' . $r . ':E' . $r)->applyFromArray($bdrBottomM);
            }
        }

        // Render Anak (9 rows to balance Dewasa, with last 3 rows blank)
        for ($r = 20; $r <= 28; $r++) {
            $isAlt = $r % 2 === 1;
            $bg = $isAlt ? ['fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => $gridBg]]] : [];

            if (isset($anakRowMap[$r])) {
                [$label, $key] = $anakRowMap[$r];
                $sheet->setCellValue('F' . $r, $label);
                $sheet->getStyle('F' . $r)->applyFromArray($styleSizeLbl + $bg + $bdrThinTop);

                $sheet->setCellValue('G' . $r, $grid['anak']['short'][$key] ?? '');
                $sheet->getStyle('G' . $r)->applyFromArray($styleGridVal + $bg + $bdrThinTop);

                $sheet->setCellValue('H' . $r, $grid['anak']['long'][$key] ?? '');
                $sheet->getStyle('H' . $r)->applyFromArray($styleGridVal + $bg + $bdrThinTop);

                $sheet->mergeCells('I' . $r . ':J' . $r);
                $sheet->getStyle('I' . $r . ':J' . $r)->applyFromArray($styleGridVal + $bg + $bdrThinTop);
            } else {
                // Empty balancing rows
                $sheet->setCellValue('F' . $r, '');
                $sheet->getStyle('F' . $r)->applyFromArray($styleSizeLbl + $bg + $bdrThinTop);

                $sheet->setCellValue('G' . $r, '');
                $sheet->getStyle('G' . $r)->applyFromArray($styleGridVal + $bg + $bdrThinTop);

                $sheet->setCellValue('H' . $r, '');
                $sheet->getStyle('H' . $r)->applyFromArray($styleGridVal + $bg + $bdrThinTop);

                $sheet->mergeCells('I' . $r . ':J' . $r);
                $sheet->getStyle('I' . $r . ':J' . $r)->applyFromArray($styleGridVal + $bg + $bdrThinTop);
            }

            if ($r === 28) {
                $sheet->getStyle('F' . $r . ':J' . $r)->applyFromArray($bdrBottomM);
            }
        }

        // ── Rows 29-31: Spacer ──
        for ($r = 29; $r <= 31; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(18);
        }

        // ── Signature Area (Rows 32-37, No Borders) ──
        $styleSigLbl = [
            'font'      => ['bold' => true, 'color' => ['rgb' => $navy], 'size' => 10, 'name' => $fontSegoe],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ];
        $styleSigDot = [
            'font'      => ['bold' => true, 'color' => ['rgb' => $navy], 'size' => 10, 'name' => $fontSegoe],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ];

        // Box 1: DESAINER
        $sheet->setCellValue('A32', 'DESAINER');
        $sheet->mergeCells('A32:C32');
        $sheet->getStyle('A32:C32')->applyFromArray($styleSigLbl);
        $sheet->mergeCells('A33:C35'); // Spacer for signature
        $sheet->setCellValue('A36', '---');
        $sheet->mergeCells('A36:C36');
        $sheet->getStyle('A36:C36')->applyFromArray($styleSigDot);

        // Box 2: DIVISI I (PRINT)
        $sheet->setCellValue('D32', 'DIVISI I (PRINT)');
        $sheet->mergeCells('D32:G32');
        $sheet->getStyle('D32:G32')->applyFromArray($styleSigLbl);
        $sheet->mergeCells('D33:G35');
        $sheet->setCellValue('D36', '---');
        $sheet->mergeCells('D36:G36');
        $sheet->getStyle('D36:G36')->applyFromArray($styleSigDot);

        // Box 3: DIVISI II (PRESS)
        $sheet->setCellValue('H32', 'DIVISI II (PRESS)');
        $sheet->mergeCells('H32:J32');
        $sheet->getStyle('H32:J32')->applyFromArray($styleSigLbl);
        $sheet->mergeCells('H33:J35');
        $sheet->setCellValue('H36', '---');
        $sheet->mergeCells('H36:J36');
        $sheet->getStyle('H36:J36')->applyFromArray($styleSigDot);

        for ($r = 32; $r <= 37; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(18);
        }

        // ── Set print area & outer border ──
        $sheet->getPageSetup()->setPrintArea('A1:J37');
        $sheet->getStyle('A1:J37')->applyFromArray($bdrOutline);

        // ═══════════════════════════════════════════════════════════════
        // SHEET 2 — "daftar_pemain" (Portrait A4)
        // ═══════════════════════════════════════════════════════════════
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('daftar_pemain');
        $sheet2->getPageSetup()
            ->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_PORTRAIT)
            ->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4);
        $sheet2->setShowGridLines(false);

        // Apply targeted thin borders to table headers (row 4)
        $sheet2->getStyle('A4:J4')->applyFromArray($bdrThinAll);

        // Headers
        $sheet2->setCellValue('A1', 'DAFTAR PEMAIN & RINCIAN ATRIBUT');
        $sheet2->mergeCells('A1:J1');
        $sheet2->getStyle('A1:J1')->applyFromArray($styleHdr);
        $sheet2->getRowDimension(1)->setRowHeight(30);

        $sheet2->setCellValue('A2', 'No. Pesanan: ' . $order->order_number);
        $sheet2->mergeCells('A2:J2');
        $sheet2->getStyle('A2:J2')->applyFromArray($styleSub);
        $sheet2->getRowDimension(2)->setRowHeight(20);

        // Table Headers
        $sheet2->setCellValue('A4', 'No');
        $sheet2->getStyle('A4')->applyFromArray($styleSub);

        $sheet2->setCellValue('B4', 'Nama Punggung');
        $sheet2->mergeCells('B4:D4');
        $sheet2->getStyle('B4:D4')->applyFromArray($styleSub);

        $sheet2->setCellValue('E4', 'No Punggung');
        $sheet2->mergeCells('E4:F4');
        $sheet2->getStyle('E4:F4')->applyFromArray($styleSub);

        $sheet2->setCellValue('G4', 'Size');
        $sheet2->getStyle('G4')->applyFromArray($styleSub);

        $sheet2->setCellValue('H4', 'Keterangan');
        $sheet2->mergeCells('H4:J4');
        $sheet2->getStyle('H4:J4')->applyFromArray($styleSub);

        $sheet2->getStyle('A4:J4')->applyFromArray($bdrOutline);
        $sheet2->getRowDimension(4)->setRowHeight(22);

        $rowNum = 5;
        if ($order->itemDetails && $order->itemDetails->isNotEmpty()) {
            foreach ($order->itemDetails as $index => $detail) {
                // Determine deviations
                $diffs = [];

                $itemBahan = $detail->customizations['jenis_bahan'] ?? null;
                if ($itemBahan && strtoupper(trim($itemBahan)) !== $majorityBahan) {
                    $diffs[] = ucwords(strtolower(trim($itemBahan)));
                }

                $itemKerah = $detail->customizations['jenis_kerah'] ?? null;
                if ($itemKerah && strtoupper(trim($itemKerah)) !== $majorityKerah) {
                    $diffs[] = ucwords(strtolower(trim($itemKerah)));
                }

                $itemPotongan = $detail->customizations['jenis_pola'] ?? null;
                if ($itemPotongan && strtoupper(trim($itemPotongan)) !== $majorityPotongan) {
                    $diffs[] = ucwords(strtolower(trim($itemPotongan)));
                }

                $itemLengan = $detail->customizations['lengan'] ?? null;
                if ($itemLengan && strtoupper(trim($itemLengan)) !== $majorityLengan) {
                    $diffs[] = ucwords(strtolower(trim($itemLengan)));
                }

                foreach (\App\Models\Category::optionalAttributeIds() as $optAttrId) {
                    $optVal = $detail->customizations[$optAttrId] ?? null;
                    if ($optVal && trim($optVal) !== '' && trim($optVal) !== '-') {
                        $diffs[] = trim($optVal);
                    }
                }

                if ($detail->keterangan) {
                    $diffs[] = trim($detail->keterangan);
                }

                $keteranganStr = !empty($diffs) ? implode(', ', array_values(array_unique($diffs))) : '-';

                // Render player row
                $sheet2->setCellValue('A' . $rowNum, $index + 1);
                $sheet2->getStyle('A' . $rowNum)->applyFromArray($styleVal);

                $sheet2->setCellValue('B' . $rowNum, $detail->nama_punggung ?? '-');
                $sheet2->mergeCells('B' . $rowNum . ':D' . $rowNum);
                $sheet2->getStyle('B' . $rowNum . ':D' . $rowNum)->applyFromArray($styleValLeft);

                $sheet2->setCellValue('E' . $rowNum, $detail->no_punggung ?? '-');
                $sheet2->mergeCells('E' . $rowNum . ':F' . $rowNum);
                $sheet2->getStyle('E' . $rowNum . ':F' . $rowNum)->applyFromArray($styleVal);

                $sheet2->setCellValue('G' . $rowNum, $detail->size ?? '-');
                $sheet2->getStyle('G' . $rowNum)->applyFromArray($styleVal);

                $sheet2->setCellValue('H' . $rowNum, $keteranganStr);
                $sheet2->mergeCells('H' . $rowNum . ':J' . $rowNum);
                $sheet2->getStyle('H' . $rowNum . ':J' . $rowNum)->applyFromArray($styleValLeft);

                $sheet2->getStyle('A' . $rowNum . ':J' . $rowNum)->applyFromArray($bdrThinAll);
                $sheet2->getRowDimension($rowNum)->setRowHeight(20);
                $rowNum++;
            }
        } else {
            $sheet2->setCellValue('A' . $rowNum, 'Tidak ada data item pesanan.');
            $sheet2->mergeCells('A' . $rowNum . ':J' . $rowNum);
            $sheet2->getStyle('A' . $rowNum)->applyFromArray($styleValLeft);
            $sheet2->getStyle('A' . $rowNum . ':J' . $rowNum)->applyFromArray($bdrThinAll);
            $sheet2->getRowDimension($rowNum)->setRowHeight(20);
            $rowNum++;
        }

        // Apply outer border to data and set print area
        $sheet2->getStyle('A4:J' . ($rowNum - 1))->applyFromArray($bdrOutline);
        $sheet2->getPageSetup()->setPrintArea('A1:J' . ($rowNum - 1));

        // ═══════════════════════════════════════════════════════════════
        // SHEET 3 — "belakang" (Landscape A4)
        // ═══════════════════════════════════════════════════════════════
        $sheet3 = $spreadsheet->createSheet();
        $sheet3->setTitle('belakang');
        $sheet3->getPageSetup()
            ->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4);
        $sheet3->getPageMargins()->setTop(0.75)->setBottom(0.75)->setLeft(0.25)->setRight(0.25);
        $sheet3->setShowGridLines(false);

        $mockupDepan    = null;
        $mockupBelakang = null;
        $detailDepan    = null;
        $detailBelakang = null;
        $sponsorPaths   = [];
        foreach ($designFiles as $f) {
            $role = $f['role'] ?? null;
            if ($role === 'mockup_depan')       $mockupDepan    = $f['path'];
            elseif ($role === 'mockup_belakang')  $mockupBelakang = $f['path'];
            elseif ($role === 'detail_depan')     $detailDepan    = $f['path'];
            elseif ($role === 'detail_belakang') $detailBelakang = $f['path'];
            elseif ($role === 'sponsor')         $sponsorPaths[] = $f['path'];
        }

        // ── Row 1: RINCIAN header ──
        $styleRincianHdr = [
            'font'      => ['bold' => true, 'size' => 11, 'name' => $fontCalibri],
            'borders'   => ['top' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_MEDIUM, 'color' => ['rgb' => '000000']],
                            'bottom' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_MEDIUM, 'color' => ['rgb' => '000000']],
                            'left' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_MEDIUM, 'color' => ['rgb' => '000000']]],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ];
        $sheet3->setCellValue('A1', 'RINCIAN');
        $sheet3->mergeCells('A1:N1');
        $sheet3->getStyle('A1:N1')->applyFromArray($styleRincianHdr);
        $sheet3->getRowDimension(1)->setRowHeight(15);

        // ── Rows 2-22: Image area ──
        $sheet3->mergeCells('A2:N22');
        $sheet3->getStyle('A2:N22')->applyFromArray(['borders' => ['left' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_MEDIUM, 'color' => ['rgb' => '000000']]]]);
        $sheet3->getRowDimension(22)->setRowHeight(15);

        // Embed mockup & detail images in the large area
        $bigImgRow = 4;
        if ($mockupDepan) {
            $p = storage_path('app/public/' . $mockupDepan);
            if (file_exists($p)) {
                try {
                    $d = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
                    $d->setPath($p)->setHeight(250)->setCoordinates('B' . $bigImgRow)->setWorksheet($sheet3);
                } catch (\Exception $e) {}
            }
        }
        if ($mockupBelakang) {
            $p = storage_path('app/public/' . $mockupBelakang);
            if (file_exists($p)) {
                try {
                    $d = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
                    $d->setPath($p)->setHeight(250)->setCoordinates('H' . $bigImgRow)->setWorksheet($sheet3);
                } catch (\Exception $e) {}
            }
        }

        // ── Row 23: Separator ──
        $sheet3->mergeCells('A23:N23');
        $sheet3->getStyle('A23:N23')->applyFromArray(['borders' => ['left' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_MEDIUM, 'color' => ['rgb' => '000000']]]]);
        $sheet3->getRowDimension(23)->setRowHeight(15);

        // ── Row 24: Section titles ──
        $styleSecHdr = [
            'font'      => ['bold' => true, 'size' => 11, 'name' => $fontCalibri],
            'borders'   => ['top'    => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_MEDIUM, 'color' => ['rgb' => '000000']],
                            'bottom' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_MEDIUM, 'color' => ['rgb' => '000000']],
                            'left'   => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_MEDIUM, 'color' => ['rgb' => '000000']]],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_BOTTOM],
        ];
        $sheet3->setCellValue('A24', 'DETAIL DEPAN');
        $sheet3->mergeCells('A24:D24');
        $sheet3->getStyle('A24:D24')->applyFromArray($styleSecHdr);

        $sheet3->setCellValue('E24', 'NAMA & NO PUNGGUNG');
        $sheet3->mergeCells('E24:H24');
        $sheet3->getStyle('E24:H24')->applyFromArray($styleSecHdr);

        $sheet3->setCellValue('I24', 'DETAIL SPONSOR');
        $sheet3->mergeCells('I24:N24');
        $sheet3->getStyle('I24:N24')->applyFromArray($styleSecHdr);
        $sheet3->getRowDimension(24)->setRowHeight(15);

        // ── Rows 25-33: Image boxes ──
        $styleImgBox = [
            'borders' => ['left' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_MEDIUM, 'color' => ['rgb' => '000000']]],
        ];

        $sheet3->mergeCells('A25:D33');
        $sheet3->getStyle('A25:D33')->applyFromArray($styleImgBox);

        $sheet3->mergeCells('E25:H33');
        $sheet3->getStyle('E25:H33')->applyFromArray($styleImgBox);

        $sheet3->mergeCells('I25:N33');
        $sheet3->getStyle('I25:N33')->applyFromArray($styleImgBox);

        for ($r = 25; $r <= 33; $r++) {
            $sheet3->getRowDimension($r)->setRowHeight(15);
        }

        // Detail depan image in A25:D33
        if ($detailDepan) {
            $p = storage_path('app/public/' . $detailDepan);
            if (file_exists($p)) {
                try {
                    $d = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
                    $d->setPath($p)->setHeight(80)->setCoordinates('B' . 26)->setWorksheet($sheet3);
                } catch (\Exception $e) {}
            }
        }

        // Detail belakang image in E25:H33
        if ($detailBelakang) {
            $p = storage_path('app/public/' . $detailBelakang);
            if (file_exists($p)) {
                try {
                    $d = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
                    $d->setPath($p)->setHeight(80)->setCoordinates('F' . 26)->setWorksheet($sheet3);
                } catch (\Exception $e) {}
            }
        }

        // Sponsor images in I25:N33
        $sponsorImgsPerRow = 2;
        for ($idx = 0; $idx < min(count($sponsorPaths), 4); $idx++) {
            $p = storage_path('app/public/' . $sponsorPaths[$idx]);
            if (!file_exists($p)) continue;
            $col = ($idx % 2 === 0) ? 'J' : 'L';
            $row = 26 + intdiv($idx, 2) * 3;
            try {
                $d = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
                $d->setPath($p)->setHeight(60)->setCoordinates($col . $row)->setWorksheet($sheet3);
            } catch (\Exception $e) {}
        }

        // ── Outer border for sheet 3 ──
        $sheet3->getStyle('A1:N33')->applyFromArray($bdrOutline);

        // ── WRITE FILE ──
        // ═══════════════════════════════════════════════════════════════
        $spreadsheet->setActiveSheetIndex(0);

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $filename = $order->order_number . '-spk.xlsx';



        // Default mode: download
        $tempFile = tempnam(sys_get_temp_dir(), 'export');
        $writer->save($tempFile);

        return response()->download($tempFile, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function uploadSpkFile(Request $request, Order $order)
    {
        $request->validate([
            'file' => 'required|file|mimes:jpg,jpeg,png,pdf,zip,rar,ai,eps,psd|max:20480',
            'role' => 'required|string|in:mockup_depan,mockup_belakang,detail_depan,detail_belakang,sponsor,pola',
        ]);

        $file = $request->file('file');
        $role = $request->input('role');

        $path = $file->store('design-files/' . $order->order_number, 'public');

        if (!$order->designRequest) {
            return response()->json(['success' => false, 'message' => 'Design request tidak ditemukan.'], 404);
        }

        $designFiles = $order->designRequest->design_files ?? [];

        // Single-use roles: remove any existing file with that role
        if (in_array($role, ['mockup_depan', 'mockup_belakang', 'detail_depan', 'detail_belakang'])) {
            $designFiles = array_values(array_filter($designFiles, fn($f) => ($f['role'] ?? null) !== $role));
        }

        $designFiles[] = [
            'name' => $file->getClientOriginalName(),
            'path' => $path,
            'size' => $file->getSize(),
            'type' => $file->getMimeType(),
            'role' => $role,
        ];

        $order->designRequest->update([
            'design_files' => $designFiles
        ]);

        return response()->json([
            'success' => true,
            'message' => 'File berhasil diunggah ke slot SPK.',
            'file' => [
                'name' => $file->getClientOriginalName(),
                'url' => asset('storage/' . $path),
                'path' => $path,
                'role' => $role,
            ]
        ]);
    }

    public function deleteSpkFile(Request $request, Order $order)
    {
        $request->validate([
            'path' => 'required|string',
        ]);

        $path = $request->input('path');

        if (!$order->designRequest) {
            return response()->json(['success' => false, 'message' => 'Design request tidak ditemukan.'], 404);
        }

        $designFiles = $order->designRequest->design_files ?? [];
        $found = false;

        $newDesignFiles = [];
        foreach ($designFiles as $f) {
            if (($f['path'] ?? null) === $path) {
                $found = true;
                if (\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($path);
                }
            } else {
                $newDesignFiles[] = $f;
            }
        }

        if ($found) {
            $order->designRequest->update([
                'design_files' => $newDesignFiles
            ]);
            return response()->json(['success' => true, 'message' => 'File berhasil dihapus dari SPK.']);
        }

        return response()->json(['success' => false, 'message' => 'File tidak ditemukan.'], 404);
    }

    public function updateSpkNotes(Request $request, Order $order)
    {
        $request->validate([
            'notes' => 'nullable|string|max:5000',
        ]);

        if (!$order->designRequest) {
            return response()->json(['success' => false, 'message' => 'Design request tidak ditemukan.'], 404);
        }

        $order->designRequest->update([
            'additional_notes' => $request->input('notes')
        ]);

        return response()->json(['success' => true, 'message' => 'Catatan SPK berhasil diperbarui.']);
    }

    public function uploadInvoice(Request $request, Order $order)
    {
        $request->validate([
            'file' => 'required|file|mimes:pdf,png,jpg,jpeg|max:10240',
        ]);

        $file = $request->file('file');
        $filePath = $file->store('invoices/' . $order->order_number, 'public');

        $invoice = OrderInvoice::create([
            'order_id' => $order->id,
            'file_path' => $filePath,
            'file_name' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
            'file_type' => $file->getClientOriginalExtension(),
            'uploaded_by' => auth()->id(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Invoice berhasil diupload.',
            'invoice' => [
                'id' => $invoice->id,
                'name' => $invoice->file_name,
                'size' => $invoice->file_size,
                'type' => $invoice->file_type,
                'url' => asset('storage/' . $invoice->file_path),
                'uploaded_at' => $invoice->created_at->format('d/m/Y H:i'),
                'uploaded_by' => $invoice->uploader?->name,
            ],
        ]);
    }

    public function invoiceFiles(Order $order)
    {
        $files = $order->invoices()->with('uploader')->latest()->get()->map(fn($inv) => [
            'id' => $inv->id,
            'name' => $inv->file_name,
            'size' => $inv->file_size,
            'type' => $inv->file_type,
            'url' => asset('storage/' . $inv->file_path),
            'uploaded_at' => $inv->created_at->format('d/m/Y H:i'),
            'uploaded_by' => $inv->uploader?->name,
        ]);

        return response()->json(['files' => $files]);
    }

    public function deleteInvoice(Order $order, $invoiceId)
    {
        $invoice = $order->invoices()->findOrFail($invoiceId);

        \Illuminate\Support\Facades\Storage::disk('public')->delete($invoice->file_path);
        $invoice->delete();

        return response()->json(['success' => true, 'message' => 'Invoice berhasil dihapus.']);
    }

    public function updateItems(Request $request, Order $order)
    {
        $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required|exists:order_item_details,id',
            'items.*.no_punggung' => 'nullable|string|max:50',
            'items.*.nama_punggung' => 'nullable|string|max:100',
            'items.*.model_lengan' => 'nullable|string|max:100',
            'items.*.size' => 'nullable|string|max:20',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.customizations' => 'nullable|array',
        ]);

        $itemsData = $request->input('items');
        
        DB::transaction(function() use ($itemsData, $order) {
            $totalItemPrice = 0;
            
            foreach ($itemsData as $item) {
                $detail = OrderItemDetail::findOrFail($item['id']);
                
                $rowCustom = $item['customizations'] ?? $detail->customizations ?? [];
                // Sync model_lengan with customizations fallback
                $modelLengan = $item['model_lengan'] ?? $rowCustom['lengan_jahitan'] ?? $rowCustom['lengan'] ?? $detail->model_lengan;

                $detail->update([
                    'no_punggung' => $item['no_punggung'] ?? null,
                    'nama_punggung' => $item['nama_punggung'] ?? null,
                    'model_lengan' => $modelLengan,
                    'size' => $item['size'] ?? null,
                    'price' => $item['price'] ?? 0,
                    'customizations' => $rowCustom,
                ]);
                $totalItemPrice += (float) ($item['price'] ?? 0);
            }
            
            // Prioritas fee
            $prioritas = $order->designRequest?->priority ?? 'normal';
            $biayaPrioritas = match ($prioritas) {
                'express' => 50000.0,
                'super_express' => 150000.0,
                default => 0.0,
            };
            
            $newTotalPrice = $totalItemPrice + $biayaPrioritas;
            $totalQty = count($itemsData);
            
            // Update Order total_price
            $order->update([
                'total_price' => $newTotalPrice
            ]);
            
            // Update OrderItem subtotal/price per item if single
            $singleItem = $order->orderItems()->first();
            if ($singleItem) {
                $singleItem->update([
                    'qty' => $totalQty,
                    'price_per_item' => $totalQty > 0 ? ($totalItemPrice / $totalQty) : 0,
                    'subtotal' => $totalItemPrice,
                ]);
            }
            
            // Update related payment amount
            if ($order->payment) {
                $order->payment->update([
                    'amount' => $newTotalPrice
                ]);
            }
        });

        return response()->json(['success' => true, 'message' => 'Detail item pesanan & harga invoice berhasil diperbarui.']);
    }

    public function updateOrderNumber(Request $request, Order $order)
    {
        $request->validate([
            'order_number' => 'required|string|max:50|unique:orders,order_number,' . $order->id,
        ]);

        try {
            $order->update(['order_number' => $request->order_number]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Nomor pesanan gagal diubah. Mungkin terjadi konflik, coba nomor lain.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Nomor pesanan berhasil diubah.',
            'order_number' => $request->order_number,
        ]);
    }

    /**
     * Resolve SPK field values from itemDetails.customizations via system_tag.
     * Returns ['attrId' => majorityValue, ...] + 'lengan' => 'long'|'short'.
     */
    private function resolveSpkFields(Order $order): array
    {
        $tagToAttrId = [];
        $sleeveOptionMap = [];

        foreach (\App\Models\Category::all() as $cat) {
            foreach (($cat->attributes_schema ?? []) as $attr) {
                $tag = $attr['system_tag'] ?? '';
                if ($tag && !isset($tagToAttrId[$tag])) {
                    $tagToAttrId[$tag] = $attr['id'];
                }
                if ($tag === 'is_sleeve_type') {
                    foreach (($attr['options'] ?? []) as $opt) {
                        if (!empty($opt['sleeve'])) {
                            $sleeveOptionMap[$attr['id']][$opt['value']] = $opt['sleeve'];
                        }
                    }
                }
            }
        }

        $tagToColumn = [
            'is_fabric_type'       => 'material',
            'is_collar_type'       => 'collar_style',
            'is_cut_type'          => 'jenis_potongan',
            'is_sleeve_joint_type' => 'lengan_jahitan',
        ];

        $results = [];
        foreach ($tagToAttrId as $tag => $attrId) {
            if ($tag === 'is_sleeve_type') {
                $results[$attrId] = $this->resolveMajoritySleeve($order, $attrId, $sleeveOptionMap[$attrId] ?? []);
                continue;
            }
            $col = $tagToColumn[$tag] ?? null;
            $fallback = $col && $order->designRequest ? ($order->designRequest->{$col} ?? '-') : '-';
            $results[$attrId] = $this->resolveMajorityValue($order, $attrId, $fallback);
        }

        $legacy = function (string $col) use ($order): string {
            $val = $order->designRequest?->{$col} ?? null;
            return ($val === null || trim($val) === '' || trim($val) === '-') ? '-' : strtoupper(trim($val));
        };

        $fabricAttr = $tagToAttrId['is_fabric_type'] ?? null;
        $collarAttr = $tagToAttrId['is_collar_type'] ?? null;
        $jointAttr  = $tagToAttrId['is_sleeve_joint_type'] ?? null;
        $sleeveAttr = $tagToAttrId['is_sleeve_type'] ?? null;

        $results['bahan']          = $fabricAttr ? ($results[$fabricAttr] ?? $legacy('material')) : $legacy('material');
        $results['kerah']          = $collarAttr ? ($results[$collarAttr] ?? $legacy('collar_style')) : $legacy('collar_style');
        $results['jenis_potongan'] = $jointAttr ? ($results[$jointAttr] ?? $legacy('jenis_potongan')) : $legacy('jenis_potongan');
        $results['lengan_jahitan'] = $sleeveAttr ? $this->resolveMajorityValue($order, $sleeveAttr, $legacy('lengan_jahitan')) : $legacy('lengan_jahitan');
        $results['lengan']         = $sleeveAttr ? ($results[$sleeveAttr] ?? 'short') : 'short';

        return $results;
    }

    private function resolveMajorityValue(Order $order, string $attrId, string $fallback): string
    {
        if (!$order->itemDetails || $order->itemDetails->isEmpty()) {
            return strtoupper(trim($fallback));
        }
        $counts = [];
        foreach ($order->itemDetails as $detail) {
            $val = $detail->customizations[$attrId] ?? null;
            if (!$val) $val = $fallback;
            $val = $val ? strtoupper(trim($val)) : '-';
            if ($val === '-') continue;
            $counts[$val] = ($counts[$val] ?? 0) + 1;
        }
        if (empty($counts)) return strtoupper(trim($fallback));
        arsort($counts);
        return key($counts);
    }

    private function resolveMajoritySleeve(Order $order, string $attrId, array $optionMap): string
    {
        if (!$order->itemDetails || $order->itemDetails->isEmpty()) {
            return 'short';
        }
        $counts = ['long' => 0, 'short' => 0];
        foreach ($order->itemDetails as $detail) {
            $val = $detail->customizations[$attrId] ?? null;
            if ($val !== null && isset($optionMap[$val])) {
                $counts[$optionMap[$val]]++;
            }
        }
        if ($counts['long'] === 0 && $counts['short'] === 0) return 'short';
        return $counts['long'] > $counts['short'] ? 'long' : 'short';
    }
}
