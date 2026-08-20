<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\StoreCartOrderRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemDetail;
use App\Models\DesignRequest;
use App\Models\OrderStatusHistory;
use App\Models\Chat;
use App\Models\ChatMessage;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\User;
use App\Services\ImageService;

class OrderController extends Controller
{
    public function store(StoreOrderRequest $request)
    {
        $data = $request->validated();

        $order = DB::transaction(function () use ($data, $request) {
            $addressId = $data['address_id'] ?? null;
            if ($addressId) {
                \App\Models\CustomerAddress::where('user_id', auth()->id())->update(['is_primary' => false]);
                \App\Models\CustomerAddress::where('id', $addressId)->where('user_id', auth()->id())->update(['is_primary' => true]);
            }

            $todayPrefix = 'NVS-' . now()->format('Ymd') . '-';
            $lastOrder = Order::where('order_number', 'like', $todayPrefix . '%')->orderBy('order_number', 'desc')->lockForUpdate()->first();
            $nextSeq = $lastOrder ? (int) substr($lastOrder->order_number, -3) + 1 : 1;
            $orderNumber = $todayPrefix . str_pad($nextSeq, 3, '0', STR_PAD_LEFT);

            $category = !empty($data['category_id']) ? \App\Models\Category::find($data['category_id']) : null;
            $basePrice = $category ? floatval($category->base_price) : 85000;
            $schema = $category ? ($category->attributes_schema ?? []) : [];

            $totalQty = 0;
            $subtotal = 0;
            $calculatedItems = [];

            if (!empty($data['items']) && is_array($data['items'])) {
                $totalQty = count($data['items']);
                foreach ($data['items'] as $item) {
                    $itemPrice = $basePrice;
                    $rowCustom = $item['customizations'] ?? [];
                    if (is_string($rowCustom)) {
                        $rowCustom = json_decode($rowCustom, true) ?? [];
                    }

                    // Modifiers from all category attributes (jersey + bawahan via depends_on)
                    foreach ($schema as $attr) {
                        $selectedVal = $rowCustom[$attr['id']] ?? null;
                        if ($selectedVal && !empty($attr['options'])) {
                            $opt = collect($attr['options'])->firstWhere('value', $selectedVal);
                            if ($opt) {
                                $itemPrice += floatval($opt['price_modifier'] ?? 0);
                            }
                        }
                    }

                    $subtotal += $itemPrice;
                    $calculatedItems[] = [
                        'item' => $item,
                        'price' => $itemPrice
                    ];
                }
            } else {
                $totalQty = intval($data['total_qty'] ?? 1);
                $itemPrice = $basePrice;
                $customizations = is_array($data['customizations'] ?? null)
                    ? $data['customizations']
                    : (json_decode($data['customizations'] ?? '{}', true) ?? []);

                foreach ($schema as $attr) {
                    $selectedVal = $customizations[$attr['id']] ?? null;
                    if ($selectedVal && !empty($attr['options'])) {
                        $opt = collect($attr['options'])->firstWhere('value', $selectedVal);
                        if ($opt) {
                            $itemPrice += floatval($opt['price_modifier'] ?? 0);
                        }
                    }
                }
                $subtotal = $totalQty * $itemPrice;
            }

            $biayaPrioritas = match ($data['prioritas'] ?? 'normal') {
                'express'       => 50000,
                'super_express' => 150000,
                default         => 0,
            };
            $totalPrice = $subtotal + $biayaPrioritas;

            $prioritasLabel = match ($data['prioritas'] ?? 'normal') {
                'express'       => 'Express',
                'super_express' => 'Super Express',
                default         => 'Normal',
            };

            $catatanText = ($data['catatan'] ?? '') ? "=== Detail Pesanan ===\n" . $data['catatan'] : '';

            // Tambahkan keterangan add-ons jika ada
            $catatanAddon = trim($data['catatan_addon'] ?? '');
            if (!$catatanAddon) {
                // Fallback: build from addons JSON
                $addonsArr = is_array($data['addons'] ?? null)
                    ? $data['addons']
                    : (json_decode($data['addons'] ?? '{}', true) ?? []);
                $addonNames = [
                    'saku'        => 'Saku',
                    'knitting'    => 'Kerah/Manset Knitting',
                    'logo_timbul' => 'Logo Timbul (Emboss)',
                    'sablon'      => 'Sablon (Poliflex/DTF)',
                ];
                $activeAddons = collect($addonsArr)->filter()->keys()
                    ->map(fn($k) => $addonNames[$k] ?? $k)
                    ->implode(', ');
                if ($activeAddons) {
                    $catatanAddon = '[Add-ons Pesanan: ' . $activeAddons . ']';
                }
            }
            if ($catatanAddon) {
                $catatanText = $catatanAddon . ($catatanText ? "\n" . $catatanText : '');
            }

            // Bangun ringkasan kustomisasi umum jika ada
            $customizations = is_array($data['customizations'] ?? null)
                ? $data['customizations']
                : (json_decode($data['customizations'] ?? '{}', true) ?? []);
            if (!empty($customizations)) {
                $attrSummary = collect($customizations)
                    ->map(fn($v, $k) => ucwords(str_replace('_', ' ', $k)) . ': ' . $v)
                    ->implode("\n");
                $catatanText = $attrSummary . ($catatanText ? "\n" . $catatanText : '');
            }

            $order = Order::create([
                'user_id'     => auth()->id(),
                'order_number' => $orderNumber,
                'status'      => 'menunggu_pembayaran',
                'total_price' => $totalPrice,
                'notes'       => $catatanText,
                'admin_notes' => 'Prioritas: ' . $prioritasLabel . ' (' . $biayaPrioritas . ')',
            ]);

            // Create single order item with total qty
            OrderItem::create([
                'order_id'       => $order->id,
                'size'           => '-',
                'qty'            => $totalQty,
                'price_per_item' => $totalQty > 0 ? ($subtotal / $totalQty) : 0,
                'subtotal'       => $subtotal,
            ]);

            // Simpan detail per baris item pesanan
            if (!empty($calculatedItems)) {
                foreach ($calculatedItems as $calc) {
                    $item = $calc['item'];
                    $itemPrice = $calc['price'];
                    $rowCustom = $item['customizations'] ?? [];
                    if (is_string($rowCustom)) {
                        $rowCustom = json_decode($rowCustom, true) ?? [];
                    }
                    // Auto-set size_bawahan = item size when set_bawahan is chosen
                    if (($rowCustom['set_bawahan'] ?? '') === 'Ya' && !empty($rowCustom['tipe_bawahan'])) {
                        $rowCustom['size_bawahan'] = $item['size'] ?? 'M';
                    }
                    $modelLengan = $rowCustom['lengan_jahitan'] ?? $rowCustom['lengan'] ?? null;
                    OrderItemDetail::create([
                        'order_id'       => $order->id,
                        'no_punggung'    => $item['no'] ?? null,
                        'nama_punggung'  => $item['nama'] ?? null,
                        'model_lengan'   => $modelLengan,
                        'size'           => $item['size'] ?? 'M',
                        'customizations' => $rowCustom,
                        'price'          => $itemPrice,
                    ]);
                }
            } elseif (!empty($data['catatan'])) {
                $lines = explode("\n", trim($data['catatan']));
                foreach ($lines as $line) {
                    $line = trim($line);
                    if (empty($line)) continue;
                    $parts = array_map('trim', explode(',', $line));
                    OrderItemDetail::create([
                        'order_id'     => $order->id,
                        'no_punggung'  => $parts[0] ?? null,
                        'nama_punggung' => $parts[1] ?? null,
                        'model_lengan' => $parts[2] ?? null,
                        'size'         => $parts[3] ?? null,
                        'keterangan'   => $parts[4] ?? null,
                        'customizations' => [],
                    ]);
                }
            }

            $designFiles = [];
            $imageService = app(\App\Services\ImageService::class);

            // 1. Process Logo Files
            if ($request->hasFile('logo_files')) {
                foreach ($request->file('logo_files') as $file) {
                    $extension = strtolower($file->getClientOriginalExtension());
                    $isImage = in_array($extension, ['jpg', 'jpeg', 'png']);
                    $path = $isImage
                        ? $imageService->compressAndStore($file, 'design-files/' . $orderNumber)
                        : $file->store('design-files/' . $orderNumber, 'public');
                    $designFiles[] = [
                        'name' => $file->getClientOriginalName(),
                        'path' => $path,
                        'size' => $file->getSize(),
                        'type' => $file->getMimeType(),
                        'role' => 'logo',
                    ];
                }
            }

            // 2. Process Design Files (References)
            if ($request->hasFile('design_files')) {
                foreach ($request->file('design_files') as $file) {
                    $extension = strtolower($file->getClientOriginalExtension());
                    $isImage = in_array($extension, ['jpg', 'jpeg', 'png']);
                    $path = $isImage
                        ? $imageService->compressAndStore($file, 'design-files/' . $orderNumber)
                        : $file->store('design-files/' . $orderNumber, 'public');
                    $designFiles[] = [
                        'name' => $file->getClientOriginalName(),
                        'path' => $path,
                        'size' => $file->getSize(),
                        'type' => $file->getMimeType(),
                        'role' => 'design',
                    ];
                }
            }

            // 3. Fallback / Process single logo if uploaded directly
            $logoPath = null;
            if ($request->hasFile('logo')) {
                $file = $request->file('logo');
                $extension = strtolower($file->getClientOriginalExtension());
                $isImage = in_array($extension, ['jpg', 'jpeg', 'png']);
                $logoPath = $isImage
                    ? $imageService->compressAndStore($file, 'design-files/' . $orderNumber)
                    : $file->store('design-files/' . $orderNumber, 'public');
            }

            // If logo wasn't uploaded directly but logo_files exists, use the first logo_file
            if (!$logoPath) {
                $firstLogoFile = collect($designFiles)->firstWhere('role', 'logo');
                if ($firstLogoFile) {
                    $logoPath = $firstLogoFile['path'];
                }
            }

            // Bangun backward-compat fields dari customizations (jika ada) untuk pesanan Jersey lama
            $customizationsArr = is_array($data['customizations'] ?? null)
                ? $data['customizations']
                : (json_decode($data['customizations'] ?? '{}', true) ?? []);

            $defaultTeamName = ($category && !empty($category->name)) ? ($category->name . ' Custom') : 'Jersey Custom';
            $teamName = !empty($data['team_name']) ? $data['team_name'] : $defaultTeamName;

            DesignRequest::create([
                'order_id'         => $order->id,
                'team_name'        => $teamName,
                'nama_artikel'     => $data['nama_artikel'] ?? null,
                'nama_pemesan'     => $data['nama_pemesan'] ?? null,
                'detail_sponsor'   => $data['detail_sponsor'] ?? null,
                // Kolom lama diisi dari customizations jika ada (backward compat)
                'jenis_potongan'   => $customizationsArr['jenis_potongan'] ?? ($data['jenis_potongan'] ?? null),
                'lengan_jahitan'   => $customizationsArr['lengan_jahitan'] ?? ($data['lengan_jahitan'] ?? null),
                'material'         => $customizationsArr['bahan'] ?? ($data['bahan'] ?? null),
                'collar_style'     => $customizationsArr['kerah'] ?? ($data['kerah'] ?? null),
                'priority'         => $data['prioritas'] ?? 'normal',
                'logo'             => $logoPath,
                'design_files'     => $designFiles,
                'additional_notes' => $catatanText,
                // Kolom baru dinamis — inti dari sistem atribut dinamis
                'customizations'   => !empty($customizationsArr) ? $customizationsArr : null,
            ]);

            if (!empty($data['phone'])) {
                $request->user()->update(['phone' => $data['phone']]);
            }

            OrderStatusHistory::create([
                'order_id'   => $order->id,
                'status'     => 'menunggu_pembayaran',
                'changed_by' => auth()->id(),
                'notes'      => 'Pesanan dibuat oleh customer',
            ]);

            $this->sendSystemMessage($order, 'Pesanan Anda telah dibuat. Silakan lakukan pembayaran DP minimal 10%.');

            return $order;
        });

        Notification::sendToAllStaff(
            'new_order',
            'Pesanan Baru',
            "Pesanan baru dari <strong>{$order->user->name}</strong> — <strong>{$order->order_number}</strong> — menunggu pembayaran",
            [
                'initials' => collect(explode(' ', $order->user->name))->map(fn($w) => substr($w, 0, 1))->take(2)->implode(''),
                'role' => $order->user->role->name,
                'role_initial' => 'C',
                'role_color' => '#e53e3e',
                'order_number' => $order->order_number,
            ]
        );

        return response()->json([
            'success'     => true,
            'order'       => $order,
            'orderNumber' => $order->order_number,
        ]);
    }

    public function storeCart(StoreCartOrderRequest $request)
    {
        $data = $request->validated();

        $order = DB::transaction(function () use ($data) {
            $cartItems = \App\Models\Cart::whereIn('id', $data['cart_item_ids'])
                            ->where('user_id', auth()->id())
                            ->get();

            if ($cartItems->isEmpty()) {
                throw new \Exception('Keranjang kosong atau produk tidak valid.');
            }

            $addressId = $data['address_id'] ?? null;
            if ($addressId) {
                \App\Models\CustomerAddress::where('user_id', auth()->id())->update(['is_primary' => false]);
                \App\Models\CustomerAddress::where('id', $addressId)->where('user_id', auth()->id())->update(['is_primary' => true]);
            }

            $orderNumber = 'NVS-' . now()->format('Ymd') . '-' . str_pad(Order::whereDate('created_at', today())->count() + 1, 3, '0', STR_PAD_LEFT);

            $biayaPrioritas = match ($data['prioritas'] ?? 'normal') {
                'express'       => 50000,
                'super_express' => 150000,
                default         => 0,
            };

            $totalPrice = $biayaPrioritas;
            $allNotes = [];
            $designDataMerged = null;

            foreach ($cartItems as $index => $item) {
                if ($item->design_data) {
                    $itemTotalQty = $item->design_data['total_qty'] ?? collect($item->design_data['ukuran'] ?? [])->sum(fn($v) => (int) $v);
                    $pricePerPcs = $item->design_data['base_price_per_pcs'] ?? \App\Models\Setting::get('base_price_per_pcs', 85000);
                    $itemTotal = $itemTotalQty * $pricePerPcs;
                    
                    $totalPrice += $itemTotal;
                    $allNotes[] = "Produk " . ($index + 1) . ": " . $item->design_data['team_name'] . " (" . $item->design_data['jenis_potongan'] . ", " . $item->design_data['lengan_jahitan'] . ")";
                    
                    if (!$designDataMerged) {
                        $designDataMerged = $item->design_data;
                    }
                } else {
                    $itemTotal = $item->qty * ($item->product->price ?? 0);
                    $totalPrice += $itemTotal;
                    $allNotes[] = "Produk " . ($index + 1) . ": " . ($item->product->name ?? 'Katalog');
                }
            }

            $prioritasLabel = match ($data['prioritas'] ?? 'normal') {
                'express'       => 'Express',
                'super_express' => 'Super Express',
                default         => 'Normal',
            };

            $catatanText = "Checkout dari Keranjang (" . count($cartItems) . " Produk).\n" . implode("\n", $allNotes);

            $order = Order::create([
                'user_id'      => auth()->id(),
                'order_number' => $orderNumber,
                'status'       => 'menunggu_pembayaran',
                'total_price'  => $totalPrice,
                'notes'        => $catatanText,
                'admin_notes'  => 'Prioritas: ' . $prioritasLabel . ' (Rp ' . number_format($biayaPrioritas, 0, ',', '.') . ')',
            ]);

            foreach ($cartItems as $item) {
                if ($item->design_data) {
                    $pricePerItem = $item->design_data['base_price_per_pcs'] ?? 85000;
                    $sizes = $item->design_data['ukuran'] ?? [];
                    if (!empty($sizes)) {
                        foreach ($sizes as $size => $qty) {
                            if (($qty = (int) $qty) > 0) {
                                OrderItem::create([
                                    'order_id'       => $order->id,
                                    'size'           => $size . ' (' . $item->design_data['team_name'] . ')',
                                    'qty'            => $qty,
                                    'price_per_item' => $pricePerItem,
                                    'subtotal'       => $qty * $pricePerItem,
                                ]);
                            }
                        }
                    } else {
                        $totalQty = $item->design_data['total_qty'] ?? 0;
                        OrderItem::create([
                            'order_id'       => $order->id,
                            'size'           => '-',
                            'qty'            => $totalQty,
                            'price_per_item' => $pricePerItem,
                            'subtotal'       => $totalQty * $pricePerItem,
                        ]);
                    }

                    $designItems = $item->design_data['items'] ?? [];
                    foreach ($designItems as $it) {
                        $rowCustom = $it['customizations'] ?? [];
                        if (is_string($rowCustom)) {
                            $rowCustom = json_decode($rowCustom, true) ?? [];
                        }
                        if (($rowCustom['set_bawahan'] ?? '') === 'Ya' && !empty($rowCustom['tipe_bawahan'])) {
                            $rowCustom['size_bawahan'] = $it['size'] ?? 'M';
                        }
                        $modelLengan = $rowCustom['lengan_jahitan'] ?? $rowCustom['lengan'] ?? ($it['model_lengan'] ?? null);
                        OrderItemDetail::create([
                            'order_id'       => $order->id,
                            'no_punggung'    => $it['no'] ?? null,
                            'nama_punggung'  => $it['nama'] ?? null,
                            'model_lengan'   => $modelLengan,
                            'size'           => $it['size'] ?? 'M',
                            'customizations' => $rowCustom,
                            'price'          => $pricePerItem,
                        ]);
                    }
                } else {
                    $orderItem = OrderItem::create([
                        'order_id'       => $order->id,
                        'size'           => $item->size . ' (' . ($item->product->name ?? 'Katalog') . ')',
                        'qty'            => $item->qty,
                        'price_per_item' => $item->product->price ?? 0,
                        'subtotal'       => $item->qty * ($item->product->price ?? 0),
                    ]);

                    if (!empty($item->notes)) {
                        $num = null;
                        $nama = null;
                        if (preg_match('/Nameset:\s*(.*?)\s*\(No\.\s*(.*?)\)/i', $item->notes, $matches)) {
                            $nama = trim($matches[1]);
                            $num = trim($matches[2]);
                            if ($nama === '-') $nama = null;
                            if ($num === '-') $num = null;
                        }

                        for ($i = 0; $i < $item->qty; $i++) {
                            OrderItemDetail::create([
                                'order_id'      => $order->id,
                                'no_punggung'   => $num,
                                'nama_punggung' => $nama,
                                'model_lengan'  => $item->product->lengan_jahitan ?? '-',
                                'size'          => $item->size,
                                'keterangan'    => 'Katalog: ' . ($item->product->name ?? ''),
                            ]);
                        }
                    } else {
                        for ($i = 0; $i < $item->qty; $i++) {
                            OrderItemDetail::create([
                                'order_id'      => $order->id,
                                'no_punggung'   => null,
                                'nama_punggung' => null,
                                'model_lengan'  => $item->product->lengan_jahitan ?? '-',
                                'size'          => $item->size,
                                'keterangan'    => 'Katalog: ' . ($item->product->name ?? ''),
                            ]);
                        }
                    }
                }
            }

            if ($designDataMerged) {
                DesignRequest::create([
                    'order_id'         => $order->id,
                    'team_name'        => "Multiple Orders (Lihat Catatan)",
                    'nama_artikel'     => $designDataMerged['nama_artikel'] ?? null,
                    'nama_pemesan'     => $designDataMerged['nama_pemesan'] ?? null,
                    'detail_sponsor'   => $designDataMerged['detail_sponsor'] ?? null,
                    'jenis_potongan'   => $designDataMerged['jenis_potongan'] ?? '-',
                    'lengan_jahitan'   => $designDataMerged['lengan_jahitan'] ?? '-',
                    'material'         => $designDataMerged['bahan'] ?? '-',
                    'collar_style'     => $designDataMerged['kerah'] ?? '-',
                    'priority'         => $data['prioritas'] ?? 'normal',
                    'logo'             => null,
                    'design_files'     => [],
                    'additional_notes' => $catatanText,
                ]);
            } else {
                DesignRequest::create([
                    'order_id'         => $order->id,
                    'team_name'        => "Katalog",
                    'nama_artikel'     => null,
                    'nama_pemesan'     => null,
                    'jenis_potongan'   => '-',
                    'lengan_jahitan'   => '-',
                    'material'         => '-',
                    'collar_style'     => '-',
                    'priority'         => $data['prioritas'] ?? 'normal',
                    'additional_notes' => $catatanText,
                ]);
            }

            OrderStatusHistory::create([
                'order_id'   => $order->id,
                'status'     => 'menunggu_pembayaran',
                'changed_by' => auth()->id(),
                'notes'      => 'Pesanan (dari keranjang) dibuat oleh customer',
            ]);

            $this->sendSystemMessage($order, 'Pesanan Anda (via keranjang) telah dibuat. Silakan lakukan pembayaran DP minimal 10%.');

            \App\Models\Cart::whereIn('id', $data['cart_item_ids'])->delete();

            return $order;
        });

        Notification::sendToAllStaff(
            'new_order',
            'Pesanan Baru (Keranjang)',
            "Pesanan baru dari <strong>{$order->user->name}</strong> — <strong>{$order->order_number}</strong> — menunggu pembayaran",
            [
                'initials' => collect(explode(' ', $order->user->name))->map(fn($w) => substr($w, 0, 1))->take(2)->implode(''),
                'role' => auth()->user()->role->name,
                'role_initial' => 'C',
                'role_color' => '#e53e3e',
                'order_number' => $order->order_number,
            ]
        );

        return response()->json([
            'success'     => true,
            'order'       => $order,
            'orderNumber' => $order->order_number,
        ]);
    }

    public function approve(Order $order)
    {
        if ($order->user_id !== auth()->id()) {
            abort(403);
        }

        if ($order->status !== 'menunggu_pembayaran') {
            return response()->json([
                'success' => false,
                'message' => 'Status pesanan tidak memungkinkan untuk disetujui.',
            ], 422);
        }

        DB::transaction(function () use ($order) {
            $order->update([
                'status' => 'dikonfirmasi',
                'confirmed_at' => now(),
            ]);

            OrderStatusHistory::create([
                'order_id'   => $order->id,
                'status'     => 'dikonfirmasi',
                'changed_by' => auth()->id(),
                'notes'      => 'Customer menyetujui detail pesanan',
            ]);

            $chat = Chat::firstOrCreate([
                'order_id'    => $order->id,
                'customer_id' => $order->user_id,
            ]);
            ChatMessage::create([
                'chat_id'   => $chat->id,
                'sender_id' => auth()->id(),
                'message'   => 'Saya telah menyetujui detail pesanan. ' . $order->order_number,
            ]);
        });

        Notification::sendToAllStaff(
            'payment_success',
            'Pesanan Dikonfirmasi',
            "Pesanan <strong>{$order->order_number}</strong> telah dikonfirmasi oleh customer.",
            [
                'initials' => collect(explode(' ', $order->user->name))->map(fn($w) => substr($w, 0, 1))->take(2)->implode(''),
                'role' => $order->user->role->name,
                'role_initial' => 'C',
                'role_color' => '#16a34a',
                'order_number' => $order->order_number,
            ]
        );

        return response()->json([
            'success'     => true,
            'order'       => $order,
            'orderNumber' => $order->order_number,
        ]);
    }

    public function uploadPaymentProof(Request $request, Order $order)
    {
        if ($order->user_id !== auth()->id()) {
            abort(403);
        }

        if ($order->status !== 'menunggu_pembayaran') {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak dalam status menunggu pembayaran.',
            ], 422);
        }

        $request->validate([
            'payment_proof' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        $file = $request->file('payment_proof');
        $path = $file->store('payment-proofs/' . $order->order_number, 'public');

        Payment::updateOrCreate(
            ['order_id' => $order->id],
            [
                'payment_proof'      => $path,
                'payment_proof_name' => $file->getClientOriginalName(),
                'amount'             => $order->total_price ?? 0,
                'status'             => 'pending',
            ]
        );

        $chat = Chat::firstOrCreate([
            'order_id'    => $order->id,
            'customer_id' => $order->user_id,
        ]);

        $extension = strtolower($file->getClientOriginalExtension());
        $isImage = in_array($extension, ['jpg', 'jpeg', 'png']);
        if ($isImage) {
            $compressedPath = app(ImageService::class)->compressAndStore($file, 'chat-files');
            $chatFilePath = $compressedPath;
            $chatFileSize = Storage::disk('public')->size($compressedPath);
        } else {
            $chatFilePath = $file->store('chat-files', 'public');
            $chatFileSize = $file->getSize();
        }

        ChatMessage::create([
            'chat_id'     => $chat->id,
            'sender_id'   => auth()->id(),
            'message'     => 'Saya telah mengupload bukti pembayaran untuk ' . $order->order_number,
            'file_path'   => $chatFilePath,
            'file_name'   => $file->getClientOriginalName(),
            'file_size'   => $chatFileSize,
            'file_type'   => $file->getMimeType(),
        ]);

        Notification::sendToAllStaff(
            'payment_upload',
            'Bukti Pembayaran',
            "Customer <strong>{$order->user->name}</strong> telah mengupload bukti pembayaran untuk <strong>{$order->order_number}</strong>.",
            [
                'initials'      => collect(explode(' ', $order->user->name))->map(fn($w) => substr($w, 0, 1))->take(2)->implode(''),
                'role'          => $order->user->role->name,
                'role_initial'  => 'C',
                'role_color'    => '#16a34a',
                'order_number'  => $order->order_number,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Bukti pembayaran berhasil diupload.',
        ]);
    }

    /**
     * Dynamic Excel Template Generator
     * Dihasilkan secara otomatis (on-the-fly) berdasarkan schema atribut kategori dari database.
     */
    public function downloadTemplate(\Illuminate\Http\Request $request)
    {
        $categoryId = $request->query('category_id');
        $category = null;
        if ($categoryId) {
            $category = \App\Models\Category::find($categoryId);
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Daftar Pemain');

        // Header standar
        $headers = ['No Punggung', 'Nama Punggung', 'Ukuran'];
        $dynamicAttrs = [];

        if ($category && !empty($category->attributes_schema)) {
            foreach ($category->attributes_schema as $attr) {
                // Abaikan atribut ukuran jika sudah diwakili oleh kolom Ukuran
                if (($attr['system_tag'] ?? '') === 'is_size_type' || ($attr['id'] ?? '') === 'ukuran' || ($attr['id'] ?? '') === 'size') {
                    continue;
                }
                $headers[] = $attr['name'] ?? ucwords(str_replace('_', ' ', $attr['id']));
                $dynamicAttrs[] = $attr;
            }
        }

        // Tulis header di baris 1
        $columnIndex = 1;
        foreach ($headers as $headerText) {
            $cellCoordinate = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnIndex) . '1';
            $sheet->setCellValue($cellCoordinate, $headerText);
            
            // Format styling header (Background Navy, Teks Putih Bold)
            $sheet->getStyle($cellCoordinate)->applyFromArray([
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                    'size' => 11,
                ],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1A237E'],
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);
            $sheet->getColumnDimensionByColumn($columnIndex)->setAutoSize(true);
            $columnIndex++;
        }

        // Data Contoh (Baris 2 & 3)
        $sampleData = [
            ['10', 'ANDI', 'L'],
            ['7', 'BUDI', 'XL'],
        ];

        foreach ($sampleData as $rowIdx => $rowValues) {
            $rowNum = $rowIdx + 2;
            foreach ($rowValues as $colIdx => $val) {
                $cellCoord = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1) . $rowNum;
                $sheet->setCellValue($cellCoord, $val);
            }
        }

        // Buat Data Validation Dropdown di Excel untuk atribut yang memiliki opsi (select/radio)
        // Diterapkan untuk 100 baris pertama.
        //
        // Penting: daftar opsi ditulis ke sheet bantu "Opsi" (disembunyikan) lalu dirujuk via range
        // (mis. 'Opsi'!$A$1:$A$28). Cara ini dipakai karena Excel membatasi formula list inline
        // hingga 255 karakter — daftar opsi panjang (mis. Jenis Kerah 28 opsi) ditolak Excel dan
        // dropdown tidak akan muncul jika opsi ditulis inline sebagai string.
        $maxRows = 100;

        $helperSheet = new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($spreadsheet, 'Opsi');
        $spreadsheet->addSheet($helperSheet);
        $helperColIndex = 1;

        // Validation untuk Ukuran (Kolom C / Index 3)
        $sizeAttr = null;
        if ($category && !empty($category->attributes_schema)) {
            foreach ($category->attributes_schema as $attr) {
                if (($attr['system_tag'] ?? '') === 'is_size_type' || ($attr['id'] ?? '') === 'ukuran' || ($attr['id'] ?? '') === 'size') {
                    $sizeAttr = $attr;
                    break;
                }
            }
        }
        if ($sizeAttr && !empty($sizeAttr['options'])) {
            $sizeValues = array_values(array_column($sizeAttr['options'], 'value'));
            $helperCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($helperColIndex);
            foreach ($sizeValues as $i => $value) {
                $helperSheet->setCellValue($helperCol . ($i + 1), $value);
            }
            $sizeRange = "'Opsi'!{$helperCol}1:{$helperCol}" . count($sizeValues);
            for ($r = 2; $r <= $maxRows; $r++) {
                $validation = $sheet->getCell('C' . $r)->getDataValidation();
                $validation->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
                $validation->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_INFORMATION);
                $validation->setAllowBlank(true);
                $validation->setShowInputMessage(true);
                $validation->setShowErrorMessage(true);
                $validation->setShowDropDown(true);
                $validation->setFormula1('=' . $sizeRange);
            }
            $helperColIndex++;
        }

        // Validation untuk Atribut Dinamis Tambahan (Kolom D dan seterusnya)
        $colOffset = 4; // Start at Column D
        foreach ($dynamicAttrs as $attr) {
            if (!empty($attr['options']) && is_array($attr['options'])) {
                $optValues = array_values(array_filter(
                    array_column($attr['options'], 'value'),
                    fn ($v) => $v !== null && trim((string) $v) !== ''
                ));
                if (!empty($optValues)) {
                    $helperCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($helperColIndex);
                    foreach ($optValues as $i => $value) {
                        $helperSheet->setCellValue($helperCol . ($i + 1), $value);
                    }
                    $optRange = "'Opsi'!{$helperCol}1:{$helperCol}" . count($optValues);
                    $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colOffset);
                    for ($r = 2; $r <= $maxRows; $r++) {
                        $validation = $sheet->getCell($colLetter . $r)->getDataValidation();
                        $validation->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
                        $validation->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_INFORMATION);
                        $validation->setAllowBlank(true);
                        $validation->setShowInputMessage(true);
                        $validation->setShowErrorMessage(true);
                        $validation->setShowDropDown(true);
                        $validation->setFormula1('=' . $optRange);
                    }
                    $helperColIndex++;
                }
            }
            $colOffset++;
        }

        $helperSheet->setSheetState(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet::SHEETSTATE_HIDDEN);

        $categorySlug = $category ? \Illuminate\Support\Str::slug($category->name) : 'umum';
        $fileName = 'Template_Pemain_' . strtoupper($categorySlug) . '.xlsx';

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    private function sendSystemMessage(Order $order, string $message): void
    {
        $chat = Chat::firstOrCreate([
            'order_id'    => $order->id,
            'customer_id' => $order->user_id,
        ]);

        $admin = User::whereHas('role', fn($q) => $q->whereIn('name', Role::adminNames()))
            ->first();

        ChatMessage::create([
            'chat_id'   => $chat->id,
            'sender_id' => $admin?->id,
            'message'   => $message,
        ]);
    }
}
