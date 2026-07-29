@extends('layouts.customer')

@section('title', 'Chat — Novos')

@push('styles')
<style>
    @media (max-width: 767px) {
        footer { display: none !important; }
        .chat-container {
            height: calc(var(--chat-height, 100dvh) - 4rem) !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            border: none !important;
        }
    }
</style>
@endpush

@section('content')
<div class="max-w-6xl mx-auto px-4 py-0 md:py-8" x-data="chatApp()">
    <div class="chat-container bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden md:h-[calc(100vh-8rem)] flex flex-col md:flex-row">
    {{-- Left Panel: Chat List --}}
    <div x-show="mobileList || window.innerWidth >= 768" class="w-full flex-1 md:flex-none md:w-60 md:shrink-0 bg-white md:border-r border-gray-200 flex flex-col">
        <div class="p-4 border-b border-gray-100">
            <h2 class="font-bold text-gray-900">Pesan</h2>
        </div>
        <div class="flex-1 overflow-y-auto">
            <template x-for="chat in chats" :key="chat.id">
                <button
                    @click="selectChat(chat)"
                    :class="activeChat === chat.id ? 'bg-blue-50 border-l-4 border-[#1a237e]' : 'hover:bg-gray-50 border-l-4 border-transparent'"
                    class="w-full text-left p-4 transition-colors border-b border-gray-50"
                >
                    <div class="flex items-start gap-3">
                        <div class="relative shrink-0">
                            <template x-if="chat.sender_avatar_url">
                                <img :src="chat.sender_avatar_url" class="w-10 h-10 rounded-full object-cover" alt="Avatar">
                            </template>
                            <template x-if="!chat.sender_avatar_url">
                                <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center text-blue-900 font-bold text-sm">
                                    <span x-text="chat.name.charAt(0)"></span>
                                </div>
                            </template>
                            <span x-show="chat.online" class="absolute -bottom-0.5 -right-0.5 w-3.5 h-3.5 bg-green-500 border-2 border-white rounded-full"></span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between">
                                <span class="font-semibold text-sm text-gray-900 truncate" x-text="chat.name"></span>
                                <span class="text-xs text-gray-400 shrink-0" x-text="chat.time"></span>
                            </div>
                            <p class="text-xs text-gray-500 truncate mt-0.5" x-text="chat.lastMessage"></p>
                        </div>
                        <div class="flex items-center gap-1 shrink-0">
                            <span x-show="chat.unread > 0" class="bg-[#1a237e] text-white text-xs font-bold px-1.5 py-0.5 rounded-full min-w-[18px] text-center" x-text="chat.unread"></span>
                            <button @click.stop="deleteChat(chat)" class="text-gray-400 hover:text-white hover:bg-red-500 transition-colors rounded-full p-1.5" title="Hapus percakapan">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                            </button>
                        </div>
                    </div>
                </button>
            </template>
        </div>
    </div>

    {{-- Right Panel: Chat Window --}}
    <div x-show="!mobileList || window.innerWidth >= 768" class="flex-1 flex flex-col bg-gray-50 min-w-0">
        {{-- No chat selected --}}
        <div x-show="!activeChat" class="flex-1 flex items-center justify-center">
            <div class="text-center">
                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="mx-auto text-gray-300 mb-3"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                <p class="text-gray-500 font-medium">Pilih percakapan</p>
                <p class="text-gray-400 text-sm">Klik chat di samping untuk mulai</p>
            </div>
        </div>

        {{-- Active chat --}}
        <template x-if="activeChat">
            <div class="flex-1 flex flex-col min-h-0 min-w-0">
                {{-- Chat Header --}}
                <div class="bg-white border-b border-gray-200 px-6 py-4 flex items-center gap-3">
                    <button @click="mobileList = true" class="md:hidden p-1.5 -ml-1.5 text-gray-500 hover:text-gray-700 rounded-lg hover:bg-gray-100 transition-colors" title="Kembali">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><polyline points="12 19 5 12 12 5"/></svg>
                    </button>
                    <div class="w-10 h-10 rounded-full shrink-0">
                        <template x-if="currentChat.sender_avatar_url">
                            <img :src="currentChat.sender_avatar_url" class="w-10 h-10 rounded-full object-cover" alt="Avatar">
                        </template>
                        <template x-if="!currentChat.sender_avatar_url">
                            <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center text-blue-900 font-bold text-sm">
                                <span x-text="currentChat.name.charAt(0)"></span>
                            </div>
                        </template>
                    </div>
                    <div>
                        <p class="font-semibold text-gray-900" x-text="currentChat.name"></p>
                        <p x-show="!currentChat.unassigned" class="text-xs" :class="currentChat.online ? 'text-green-600' : 'text-gray-400'" x-text="currentChat.online ? 'Online' : 'Offline'"></p>
                    </div>
                </div>

                {{-- Messages --}}
                <div x-ref="messages" @click="openDropdownMsgId = null" class="messages-scroll flex-1 overflow-y-auto min-h-0 px-6 py-4 space-y-1">
                    <template x-for="(msg, i) in currentChat.messages" :key="i">
                        <div class="flex" :class="msg.from === 'customer' ? 'justify-end' : 'justify-start'">
                            <div class="relative max-w-[70%] min-w-[160px] group">
                                {{-- Bubble --}}
                                <div
                                    :class="msg.from === 'customer' ? 'bg-[#1a237e] text-white rounded-br-none' : 'bg-white text-gray-900 border border-gray-200 rounded-bl-none'"
                                    class="px-4 py-2.5 rounded-2xl shadow-sm"
                                >
                                    <div class="flex items-start gap-1.5">
                                        <div class="flex-1 min-w-0 space-y-1.5">
                                            {{-- Reply indicator --}}
                                            <template x-if="msg.reply_to_id">
                                                <div :class="msg.from === 'customer' ? 'bg-blue-800/40 border-blue-600/30' : 'bg-gray-100 border-gray-200'"
                                                     class="rounded-lg px-3 py-2 border-l-4 space-y-0.5 -mx-1">
                                                    <p class="text-[11px] font-semibold" :class="msg.from === 'customer' ? 'text-blue-200' : 'text-gray-500'" x-text="'Membalas ' + (msg.reply_to_from === msg.from ? 'diri sendiri' : (msg.reply_to_from === 'admin' ? 'Admin' : 'Customer'))"></p>
                                                    <p class="text-xs truncate" :class="msg.from === 'customer' ? 'text-blue-100' : 'text-gray-600'" x-text="msg.reply_to_text || '(file)'"></p>
                                                </div>
                                            </template>
                                            {{-- File attachment --}}
                                            <template x-if="msg.file_url">
                                                <div>
                                                    {{-- Image --}}
                                                    <template x-if="msg.is_image">
                                                        <div @click="openPreview(msg.file_url, msg.file_name, msg.id)"
                                                             class="-mx-1 w-full rounded-xl overflow-hidden bg-gray-200 cursor-pointer"
                                                             style="max-height: 240px; min-height: 120px;"
                                                        >
                                                            <img :src="msg.file_url" :alt="msg.file_name"
                                                                 class="w-full h-full object-cover"
                                                                 x-init="
                                                                     $el.style.opacity = '0';
                                                                     $el.addEventListener('load', () => $el.style.opacity = '1');
                                                                     if ($el.complete) $el.style.opacity = '1';
                                                                 "
                                                            >
                                                        </div>
                                                    </template>
                                                    {{-- Video --}}
                                                    <template x-if="msg.is_video">
                                                        <video :src="msg.file_url" controls class="max-w-full rounded-xl max-h-60" @click.stop></video>
                                                    </template>
                                                    {{-- Other file --}}
                                                    <template x-if="!msg.is_image && !msg.is_video">
                                                        <a :href="'/chat/download/' + msg.id"
                                                            :class="msg.from === 'customer' ? 'bg-[#1a237e] hover:bg-[#283593]' : 'bg-gray-100 hover:bg-gray-200'"
                                                            class="flex items-center gap-3 p-3 rounded-xl transition-colors min-w-0 overflow-hidden"
                                                        >
                                                            <div :class="msg.from === 'customer' ? 'bg-[#283593]' : 'bg-blue-100'" class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0">
                                                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" :class="msg.from === 'customer' ? 'text-white' : 'text-blue-900'"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/></svg>
                                                            </div>
                                                            <div class="min-w-0 flex-1">
                                                                <p class="text-sm font-medium truncate" :class="msg.from === 'customer' ? 'text-blue-100' : 'text-gray-900'" x-text="msg.file_name"></p>
                                                                <p class="text-xs" :class="msg.from === 'customer' ? 'text-blue-200' : 'text-gray-400'" x-text="msg.file_size_formatted"></p>
                                                            </div>
                                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0" :class="msg.from === 'customer' ? 'text-blue-200' : 'text-gray-400'"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                                                            </a>
                                                    </template>
                                                </div>
                                            </template>
                                            {{-- Text message --}}
                                            <template x-if="msg.text">
                                                <p class="text-sm leading-relaxed" x-text="msg.text"></p>
                                            </template>
                                            <div class="flex items-center gap-1">
                                                <p class="text-xs" :class="msg.from === 'customer' ? 'text-blue-200' : 'text-gray-400'" x-text="msg.time"></p>
                                                {{-- Read receipt --}}
                                                <template x-if="msg.from === 'customer'">
                                                    <svg class="w-3.5 h-3.5" :class="msg.is_read ? 'text-blue-300' : 'text-blue-200/60'" viewBox="0 0 24 24" fill="currentColor">
                                                        <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/>
                                                    </svg>
                                                </template>
                                            </div>
                                        </div>
                                        {{-- Dropdown trigger (top-right inside bubble) --}}
                                        <button @click.stop="toggleDropdown(msg, $event)"
                                                class="shrink-0 mt-0.5 p-0.5 opacity-0 group-hover:opacity-100 transition-opacity cursor-pointer hover:opacity-80"
                                                :class="msg.from === 'customer' ? 'text-blue-200' : 'text-gray-400'">
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="5" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="12" cy="19" r="1.5"/></svg>
                                        </button>
                                    </div>
                                </div>
                                {{-- Dropdown menu --}}
                                <div x-show="openDropdownMsgId === msg.id"
                                     @click.stop
                                     class="absolute z-20 right-0 bg-white border border-gray-200 rounded-xl shadow-lg py-1 min-w-[140px]"
                                     :class="dropdownUp ? 'bottom-full mb-1' : 'top-full mt-1'"
                                     x-transition:enter="transition ease-out duration-100"
                                     x-transition:enter-start="opacity-0 scale-95"
                                     x-transition:enter-end="opacity-100 scale-100"
                                     x-transition:leave="transition ease-in duration-75"
                                     x-transition:leave-start="opacity-100 scale-100"
                                     x-transition:leave-end="opacity-0 scale-95"
                                >
                                    <button @click="replyToMessage(msg)" class="w-full text-left px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 flex items-center gap-2.5 transition-colors">
                                        <svg class="w-4 h-4 text-gray-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 17 4 12 9 7"/><path d="M20 18v-2a4 4 0 0 0-4-4H4"/></svg>
                                        Balas
                                    </button>
                                    <button @click="copyMessage(msg)" x-show="msg.text" class="w-full text-left px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 flex items-center gap-2.5 transition-colors">
                                        <svg class="w-4 h-4 text-gray-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                                        Salin
                                    </button>
                                    <button x-show="canDeleteMessage(msg)" @click="deleteMessage(msg)" class="w-full text-left px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 flex items-center gap-2.5 transition-colors">
                                        <svg class="w-4 h-4 text-red-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>

                    {{-- Typing Indicator --}}
                    <div x-show="typing" class="flex justify-start">
                        <div class="bg-white border border-gray-200 rounded-2xl rounded-bl-none px-4 py-3 shadow-sm">
                            <div class="flex gap-1.5">
                                <span class="w-2 h-2 bg-gray-400 rounded-full animate-bounce" style="animation-delay:0ms"></span>
                                <span class="w-2 h-2 bg-gray-400 rounded-full animate-bounce" style="animation-delay:150ms"></span>
                                <span class="w-2 h-2 bg-gray-400 rounded-full animate-bounce" style="animation-delay:300ms"></span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Input --}}
                <div class="bg-white border-t border-gray-200 px-6 py-4">
                    {{-- Reply indicator --}}
                    <template x-if="replyTo">
                        <div class="flex items-center gap-3 mb-3 p-3 bg-blue-50 rounded-xl border border-blue-200 min-w-0">
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-semibold text-blue-700">Membalas</p>
                                <p class="text-sm text-blue-600 truncate" x-text="replyTo.text || replyTo.file_name || 'Pesan'"></p>
                            </div>
                            <button @click="cancelReply" class="text-blue-400 hover:text-blue-600 transition-colors p-1 rounded-lg hover:bg-blue-100">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                            </button>
                        </div>
                    </template>
                    {{-- File preview --}}
                    <template x-if="selectedFile">
                        <div class="flex items-center gap-3 mb-3 p-3 bg-gray-50 rounded-xl border border-gray-200 min-w-0">
                            <template x-if="selectedFileIsImage">
                                <img :src="selectedFilePreview" class="w-12 h-12 rounded-lg object-cover shrink-0">
                            </template>
                            <template x-if="!selectedFileIsImage">
                                <div class="w-12 h-12 rounded-lg bg-blue-100 flex items-center justify-center shrink-0">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-blue-900"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/></svg>
                                </div>
                            </template>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-gray-900 truncate" x-text="selectedFile.name"></p>
                                <p class="text-xs text-gray-500" x-text="selectedFileSizeFormatted"></p>
                            </div>
                            <button @click="removeSelectedFile" class="text-gray-400 hover:text-red-500 transition-colors p-1">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                            </button>
                        </div>
                    </template>
                    <div class="flex items-center gap-3">
                        <div class="relative" @click.outside="fileDropdownOpen = false">
                            <button @click.prevent="fileDropdownOpen = !fileDropdownOpen"
                                class="cursor-pointer p-2 text-gray-400 hover:text-[#1a237e] transition-colors rounded-lg hover:bg-gray-100"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18.84 5.6l-8.11 8.11a2 2 0 1 1-2.83-2.83l8.49-8.49"/></svg>
                            </button>
                            <input type="file" x-ref="fileInput" @change="handleFileSelect" class="hidden">
                            <div x-show="fileDropdownOpen"
                                @click="fileDropdownOpen = false"
                                class="absolute bottom-full mb-2 left-0 bg-white rounded-xl shadow-lg border border-gray-200 py-2 w-44 z-50"
                                x-transition:enter="transition ease-out duration-100"
                                x-transition:enter-start="opacity-0 translate-y-1"
                                x-transition:enter-end="opacity-100 translate-y-0"
                                x-transition:leave="transition ease-in duration-75"
                                x-transition:leave-start="opacity-100 translate-y-0"
                                x-transition:leave-end="opacity-0 translate-y-1"
                            >
                                <button @click="uploadFileType('image/*')" class="w-full text-left px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 flex items-center gap-3 transition-colors">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-green-500 shrink-0"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                    Gambar
                                </button>
                                <button @click="uploadFileType('.pdf,.doc,.docx')" class="w-full text-left px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 flex items-center gap-3 transition-colors">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-blue-500 shrink-0"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/></svg>
                                    Dokumen
                                </button>
                                <button @click="uploadFileType('.xls,.xlsx')" class="w-full text-left px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 flex items-center gap-3 transition-colors">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-emerald-600 shrink-0"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="16" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                                    Spreadsheet
                                </button>
                                <button @click="uploadFileType('.zip,.rar')" class="w-full text-left px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 flex items-center gap-3 transition-colors">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-orange-500 shrink-0"><path d="M21 8v13H3V8"/><path d="M1 3h22v5H1z"/><line x1="10" y1="12" x2="14" y2="12"/></svg>
                                    Arsip
                                </button>
                            </div>
                        </div>
                        <input
                            type="text"
                            x-model="message"
                            @keydown.enter="sendMessage"
                            placeholder="Tulis pesan..."
                            class="flex-1 px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-[#1a237e] focus:border-[#1a237e] outline-none transition-shadow"
                        >
                        <button
                            @click="sendMessage"
                            :disabled="(!message.trim() && !selectedFile) || sending"
                            :class="(message.trim() || selectedFile) && !sending ? 'bg-[#1a237e] hover:bg-[#283593] cursor-pointer' : 'bg-gray-300 cursor-not-allowed'"
                            class="text-white p-3 rounded-xl transition-colors"
                        >
                            <template x-if="!sending">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                            </template>
                            <template x-if="sending">
                                <svg class="animate-spin" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
                            </template>
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </div>
    </div>

    {{-- Lightbox --}}
    <div x-show="previewImgUrl"
         class="fixed inset-0 z-[100] bg-black/80 flex items-center justify-center"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="closePreview"
         @keydown.escape.window="closePreview"
    >
        <div class="relative max-w-[90vw] max-h-[90vh] flex items-center justify-center"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="scale-95 opacity-0"
             x-transition:enter-end="scale-100 opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="scale-100 opacity-100"
             x-transition:leave-end="scale-95 opacity-0"
             @click.stop
        >
            <img :src="previewImgUrl" :alt="previewImgName" class="max-w-full max-h-[85vh] rounded-lg object-contain">

            <div class="absolute top-4 right-4 flex items-center gap-2">
                <a :href="'/chat/download/' + previewMsgId"
                   class="w-10 h-10 bg-black/50 hover:bg-black/70 rounded-full flex items-center justify-center text-white transition-colors"
                   title="Unduh"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                </a>
                <button @click="closePreview"
                     class="w-10 h-10 bg-black/50 hover:bg-black/70 rounded-full flex items-center justify-center text-white transition-colors"
                     title="Tutup"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
        </div>
    </div>
</div>

<style>
[x-cloak] { display: none !important; }
.messages-scroll { scroll-behavior: smooth; }
</style>

<script>
function chatApp() {
    return {
        activeChat: null,
        mobileList: true,
        message: '',
        typing: false,
        sending: false,
        selectedFile: null,
        selectedFilePreview: null,
        selectedFileIsImage: false,
        fileDropdownOpen: false,
        chats: @json($chats),
        _pollTimer: null,
        previewImgUrl: null,
        previewImgName: '',
        previewMsgId: null,
        openDropdownMsgId: null,
        dropdownUp: false,
        replyTo: null,

        get currentChat() {
            return this.chats.find(c => c.id === this.activeChat);
        },

        init() {
            this._pollTimer = setInterval(() => {
                if (document.hidden) return;
                if (this.activeChat) {
                    this.pollMessages();
                } else {
                    this.pollChats();
                }
            }, 5000);

            if (window.visualViewport) {
                const el = this.$el.querySelector('.chat-container');
                const updateChatHeight = () => {
                    if (el) el.style.setProperty('--chat-height', `${window.visualViewport.height}px`);
                };
                window.visualViewport.addEventListener('resize', updateChatHeight);
            }
        },

        destroy() {
            clearInterval(this._pollTimer);
            document.body.classList.remove('overflow-hidden');
        },

        async pollChats() {
            try {
                const res = await fetch('/chat/poll-list', {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (!data.chats) return;

                for (const incoming of data.chats) {
                    const existing = this.chats.find(c => c.id === incoming.id);
                    if (existing) {
                        existing.name = incoming.name;
                        existing.sender_avatar_url = incoming.sender_avatar_url;
                        existing.time = incoming.time;
                        existing.lastMessage = incoming.lastMessage;
                        existing.unread = incoming.unread;
                        existing.online = incoming.online;
                        existing.unassigned = incoming.unassigned;
                    } else {
                        incoming.messages = [];
                        this.chats.push(incoming);
                    }
                }
            } catch (e) {}
        },

        async pollMessages() {
            try {
                if (this.activeChat) {
                    const chat = this.currentChat;
                    if (!chat) return;

                    const lastId = chat.messages.length > 0 ? chat.messages[chat.messages.length - 1].id || 0 : 0;

                    const res = await fetch('/chat/' + this.activeChat + '/poll?after=' + lastId, {
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();

                    if (data.unassigned !== undefined) {
                        chat.unassigned = data.unassigned;
                    }

                    if (data.admin) {
                        chat.name = data.admin.name;
                        chat.sender_avatar_url = data.admin.avatar_url;
                        chat.online = data.admin.online ?? false;
                    }

                    if (data.messages && data.messages.length > 0) {
                        for (const msg of data.messages) {
                            chat.messages.push(msg);
                        }
                        const last = data.messages[data.messages.length - 1];
                        if (last.text) {
                            chat.lastMessage = last.text;
                        } else if (last.file_name) {
                            chat.lastMessage = '\u{1F4CE} ' + last.file_name;
                        }
                        chat.time = last.time;
                        if (this.activeChat === chat.id) {
                            chat.unread = 0;
                            this.markRead(chat.id);
                        } else {
                            chat.unread = data.unread ?? 0;
                        }
                        this.$nextTick(() => this.scrollToBottom());
                    }
                }
            } catch (e) {}
        },

        get selectedFileSizeFormatted() {
            if (!this.selectedFile) return '';
            const bytes = this.selectedFile.size;
            const units = ['B', 'KB', 'MB'];
            let size = bytes;
            let unit = 0;
            while (size >= 1024 && unit < units.length - 1) {
                size /= 1024;
                unit++;
            }
            return size.toFixed(1) + ' ' + units[unit];
        },

        handleFileSelect(event) {
            const file = event.target.files[0];
            if (!file) return;

            const maxSize = 20 * 1024 * 1024;
            if (file.size > maxSize) {
                Swal.fire({
                    icon: 'error',
                    title: 'File terlalu besar',
                    text: 'Ukuran file maksimal 20 MB',
                });
                event.target.value = '';
                return;
            }

            this.selectedFile = file;
            this.selectedFileIsImage = file.type.startsWith('image/');

            if (this.selectedFileIsImage) {
                const reader = new FileReader();
                reader.onload = (e) => {
                    this.selectedFilePreview = e.target.result;
                };
                reader.readAsDataURL(file);
            } else {
                this.selectedFilePreview = null;
            }

            event.target.value = '';
        },

        removeSelectedFile() {
            this.selectedFile = null;
            this.selectedFilePreview = null;
            this.selectedFileIsImage = false;
        },

        uploadFileType(accept) {
            const input = this.$refs.fileInput;
            input.setAttribute('accept', accept);
            input.value = '';
            input.click();
            this.fileDropdownOpen = false;
        },

        async sendMessage() {
            if ((!this.message.trim() && !this.selectedFile) || this.sending) return;

            const chat = this.currentChat;
            this.sending = true;

            const formData = new FormData();
            formData.append('chat_id', chat.id);
            if (this.message.trim()) {
                formData.append('message', this.message.trim());
            }
            if (this.selectedFile) {
                formData.append('file', this.selectedFile);
            }
            if (this.replyTo) {
                formData.append('reply_to_id', this.replyTo.id);
            }

            try {
                const response = await fetch('{{ route("chat.send") }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                    },
                    body: formData,
                });

                if (!response.ok) {
                    const err = await response.json();
                    throw new Error(err.message || 'Gagal mengirim pesan');
                }

                const result = await response.json();
                const msg = result.message;

                if (!chat.messages.some(m => m.id === msg.id)) {
                    chat.messages.push({
                        id: msg.id,
                        from: 'customer',
                        text: msg.message || '',
                        time: msg.time || msg.created_at,
                        created_at: msg.created_at,
                        file_url: msg.file_url,
                        file_name: msg.file_name,
                        file_size_formatted: msg.file_size_formatted,
                        is_image: msg.is_image,
                        is_video: msg.is_video,
                        is_read: msg.is_read ?? false,
                        reply_to_id: msg.reply_to_id,
                        reply_to_text: msg.reply_to_text,
                        reply_to_from: msg.reply_to_from,
                    });
                }
                this.cancelReply();

                if (msg.message) {
                    chat.lastMessage = msg.message;
                } else if (msg.file_name) {
                    chat.lastMessage = '📎 ' + msg.file_name;
                }
                chat.time = msg.created_at;

                this.message = '';
                this.removeSelectedFile();

                this.$nextTick(() => this.scrollToBottom());

            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal mengirim',
                    text: error.message || 'Terjadi kesalahan saat mengirim pesan',
                });
            } finally {
                this.sending = false;
            }
        },

        async markRead(chatId) {
            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                await fetch('/chat/' + chatId + '/read', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
                });
                if (window.Alpine && Alpine.store('summary')) {
                    Alpine.store('summary').fetch();
                }
            } catch (e) {}
        },

        selectChat(chat) {
            this.activeChat = chat.id;
            chat.unread = 0;
            this.markRead(chat.id);
            this.mobileList = false;
            this.$nextTick(() => this.scrollToBottom());
        },

        scrollToBottom() {
            const el = this.$refs.messages;
            if (el) el.scrollTop = el.scrollHeight;
        },

        openPreview(url, name, id) {
            this.previewImgUrl = url;
            this.previewImgName = name;
            this.previewMsgId = id;
            document.body.classList.add('overflow-hidden');
        },

        closePreview() {
            this.previewImgUrl = null;
            this.previewImgName = '';
            this.previewMsgId = null;
            document.body.classList.remove('overflow-hidden');
        },

        toggleDropdown(msg, event) {
            if (this.openDropdownMsgId === msg.id) {
                this.openDropdownMsgId = null;
                return;
            }
            this.openDropdownMsgId = msg.id;

            const scrollEl = this.$refs?.messages;
            if (scrollEl && event?.target) {
                const msgEl = event.target.closest('.group');
                if (msgEl) {
                    const msgRect = msgEl.getBoundingClientRect();
                    const scrollRect = scrollEl.getBoundingClientRect();
                    const spaceAbove = msgRect.top - scrollRect.top;
                    const spaceBelow = scrollRect.bottom - msgRect.bottom;
                    const need = 200;
                    this.dropdownUp = spaceBelow < need && spaceAbove >= need;
                    return;
                }
            }
            this.dropdownUp = false;
        },

        copyMessage(msg) {
            if (!msg.text) return;
            navigator.clipboard.writeText(msg.text).catch(() => {});
            this.openDropdownMsgId = null;
        },

        async deleteMessage(msg) {
            const result = await Swal.fire({
                title: 'Hapus pesan ini?',
                text: 'Pesan akan dihapus secara permanen.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, hapus',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc2626',
            });

            if (!result.isConfirmed) return;

            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                const res = await fetch('/chat/message/' + msg.id, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
                });

                if (!res.ok) throw new Error();

                const chat = this.currentChat;
                if (chat) {
                    const idx = chat.messages.indexOf(msg);
                    if (idx !== -1) {
                        chat.messages.splice(idx, 1);
                    }
                }
            } catch (e) {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal menghapus',
                    text: 'Terjadi kesalahan saat menghapus pesan',
                });
            }
            this.openDropdownMsgId = null;
        },

        replyToMessage(msg) {
            this.replyTo = msg;
            this.openDropdownMsgId = null;
            this.$nextTick(() => {
                this.$el.querySelector('input[type="text"]')?.focus();
            });
        },

        cancelReply() {
            this.replyTo = null;
        },

        canDeleteMessage(msg) {
            if (msg.from !== 'customer') return false;
            if (!msg.created_at) return true;
            return Date.now() - new Date(msg.created_at).getTime() < 86400000;
        },

        async deleteChat(chat) {
            const result = await Swal.fire({
                title: 'Hapus percakapan?',
                text: 'Semua pesan dalam percakapan ini akan dihapus.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, hapus',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc2626',
            });

            if (!result.isConfirmed) return;

            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                const res = await fetch('/chat/' + chat.id, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
                });

                if (!res.ok) throw new Error();

                const idx = this.chats.indexOf(chat);
                if (idx !== -1) {
                    this.chats.splice(idx, 1);
                    if (this.activeChat === chat.id) {
                        this.activeChat = null;
                        this.mobileList = true;
                    }
                }
            } catch (e) {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal menghapus',
                    text: 'Terjadi kesalahan saat menghapus percakapan',
                });
            }
        }
    }
}
</script>
@endsection
