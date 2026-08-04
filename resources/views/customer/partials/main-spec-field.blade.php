<div class="space-y-1.5">
    <div class="flex items-center justify-between">
        <div>
            <span class="text-xs font-semibold text-gray-600" x-text="attr.name"></span>
            <template x-if="attr.system_tag === 'is_size_type' || attr.required">
                <span class="text-red-500 text-xs">*</span>
            </template>
        </div>
        <template x-if="getAttrGuideImage(attr)">
            <button type="button" @click="showAttrGuide(attr)" class="text-[10px] text-blue-900 font-semibold hover:underline flex items-center gap-0.5">
                <svg class="w-3 h-3 text-blue-900" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                Panduan
            </button>
        </template>
    </div>
    <template x-if="attr.type === 'select' || attr.type === 'radio'">
        <div>
            <template x-if="attr.system_tag === 'is_size_type'">
                <select
                    x-model="form.size"
                    @change="onGlobalSizeChange()"
                    class="w-full border border-gray-300 p-2 rounded-lg bg-white text-xs outline-none focus:ring-1 focus:ring-[#1a237e]"
                >
                    <option value="">- Pilih -</option>
                    <template x-for="(opt, oIdx) in (attr.options || [])" :key="oIdx">
                        <option :value="opt.value" x-text="opt.value"></option>
                    </template>
                </select>
            </template>
            <template x-if="attr.system_tag !== 'is_size_type'">
                <select
                    x-model="form.customizations[attr.id]"
                    class="w-full border border-gray-300 p-2 rounded-lg bg-white text-xs outline-none focus:ring-1 focus:ring-[#1a237e]"
                >
                    <option value="">- Pilih -</option>
                    <template x-for="(opt, oIdx) in (attr.options || [])" :key="oIdx">
                        <option :value="opt.value" x-text="opt.value"></option>
                    </template>
                </select>
            </template>
            <template x-if="getSelectedOptionPrice(attr) > 0">
                <div class="mt-1 flex items-center gap-1 text-[10px] text-emerald-600 font-semibold">
                    <span x-text="'+ ' + formatRupiah(getSelectedOptionPrice(attr))"></span>
                </div>
            </template>
        </div>
    </template>
    <template x-if="attr.type === 'text'">
        <input
            type="text"
            x-model="form.customizations[attr.id]"
            class="w-full border border-gray-300 p-2 rounded-lg text-xs outline-none focus:ring-1 focus:ring-[#1a237e]"
            :placeholder="'Masukkan ' + attr.name"
        >
    </template>
</div>