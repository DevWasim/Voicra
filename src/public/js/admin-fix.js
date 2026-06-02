/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Voicra Admin Panel — Icon & DOM Patch Script
 * admin-fix.js
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * This script:
 * 1. Replaces broken icon-font glyphs (i-tags, span-tags with icon classes)
 *    with correct inline SVG paths
 * 2. Injects a mobile hamburger toggle for the responsive sidebar
 * 3. Patches the empty state in the ProtectedVoiceSample table with a
 *    microphone-shield illustration
 * 4. Runs on DOMContentLoaded and observes DOM mutations for Livewire
 *    navigation re-renders
 *
 * Load via: <script src="/js/admin-fix.js" defer></script>
 * ═══════════════════════════════════════════════════════════════════════════
 */

(function () {
    'use strict';

    /* ─── SVG Icon Library ─────────────────────────────────────────────── */
    var ICONS = {
        /* Heroicon-style 24x24 outlined paths */
        'shield-check': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/></svg>',

        'users': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/></svg>',

        'dollar-sign': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>',

        'activity': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z"/></svg>',

        'file-check': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="M10.125 2.25h-4.5c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Zm0 0A9 9 0 0 1 19.5 11.25M10.125 2.25H10.5M9 15l2.25 2.25L15 12"/></svg>',

        'search': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>',

        'bell': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/></svg>',

        'settings': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>',

        'menu': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="24" height="24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>',

        'close': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="24" height="24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>',

        'chart-bar': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z"/></svg>',

        'download': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>',

        'user-plus': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.766Z"/></svg>',

        'flag': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v1.5M3 21v-6m0 0 2.77-.693a9 9 0 0 1 6.208.682l.108.054a9 9 0 0 0 6.086.71l3.114-.732a48.524 48.524 0 0 1-.005-10.499l-3.11.732a9 9 0 0 1-6.085-.711l-.108-.054a9 9 0 0 0-6.208-.682L3 4.5M3 15V4.5"/></svg>',

        'home': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/></svg>',

        'exclamation-triangle': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/></svg>',

        'microphone': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 0 0 6-6v-1.5m-6 7.5a6 6 0 0 1-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 0 1-3-3V4.5a3 3 0 1 1 6 0v8.25a3 3 0 0 1-3 3Z"/></svg>',

        'server-stack': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="M5.25 14.25h13.5m-13.5 0a3 3 0 0 1-3-3m3 3a3 3 0 1 0 0 6h13.5a3 3 0 1 0 0-6m-16.5-3a3 3 0 0 1 3-3h13.5a3 3 0 0 1 3 3m-19.5 0a4.5 4.5 0 0 1 .9-2.7L5.737 5.1a3.375 3.375 0 0 1 2.7-1.35h7.126c1.062 0 2.062.5 2.7 1.35l2.587 3.45a4.5 4.5 0 0 1 .9 2.7m0 0a3 3 0 0 1-3 3m0 3h.008v.008h-.008v-.008Zm0-6h.008v.008h-.008v-.008ZM6.75 14.25h.008v.008H6.75v-.008Z"/></svg>',

        'lock-closed': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/></svg>',

        'check-circle': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>',

        'cpu-chip': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 3v1.5M4.5 8.25H3m18 0h-1.5M4.5 12H3m18 0h-1.5m-15 3.75H3m18 0h-1.5M8.25 19.5V21M12 3v1.5m0 15V21m3.75-18v1.5m0 15V21m-9-1.5h10.5a2.25 2.25 0 0 0 2.25-2.25V6.75a2.25 2.25 0 0 0-2.25-2.25H6.75A2.25 2.25 0 0 0 4.5 6.75v10.5a2.25 2.25 0 0 0 2.25 2.25Zm.75-12h9v9h-9v-9Z"/></svg>',

        'play-circle': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0ZM15.91 11.672a.375.375 0 0 1 0 .656l-5.603 3.113a.375.375 0 0 1-.557-.328V8.887c0-.286.307-.466.557-.327l5.603 3.112Z"/></svg>',

        'signal': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="M9.348 14.652a3.75 3.75 0 0 1 0-5.304m5.304 0a3.75 3.75 0 0 1 0 5.304m-7.425 2.121a6.75 6.75 0 0 1 0-9.546m9.546 0a6.75 6.75 0 0 1 0 9.546M5.106 18.894c-3.808-3.807-3.808-9.98 0-13.788m13.788 0c3.808 3.808 3.808 9.981 0 13.788M12 12h.008v.008H12V12Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z"/></svg>',

        'clipboard-document-list': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z"/></svg>',

        'finger-print': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="M7.864 4.243A7.5 7.5 0 0 1 19.5 10.5c0 2.92-.556 5.709-1.568 8.268M5.742 6.364A7.465 7.465 0 0 0 4.5 10.5a48.667 48.667 0 0 0-1.488 7.244M12 15.75A3.75 3.75 0 0 0 15.75 12v-2.25m-4.5 6a3.75 3.75 0 0 1-3.75-3.75V10.5m0 0a3.75 3.75 0 1 1 7.5 0v1.5M12 10.5v1.5"/></svg>',

        'arrow-path': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182M2.985 19.644l3.182-3.182"/></svg>',

        'lock-open': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5V6.75a4.5 4.5 0 1 1 9 0v3.75M3.75 21.75h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H3.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/></svg>',

        'x-circle': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>',

        'check-badge': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 0 1-1.043 3.296 3.745 3.745 0 0 1-3.296 1.043A3.745 3.745 0 0 1 12 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 0 1-3.296-1.043 3.745 3.745 0 0 1-1.043-3.296A3.745 3.745 0 0 1 3 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 0 1 1.043-3.296 3.746 3.746 0 0 1 3.296-1.043A3.746 3.746 0 0 1 12 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 0 1 3.296 1.043 3.746 3.746 0 0 1 1.043 3.296A3.745 3.745 0 0 1 21 12Z"/></svg>',

        'question-mark-circle': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827m0 0v.75m0-3.375V12M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z"/></svg>',

        /* 64px Microphone-Shield illustration for empty state */
        'microphone-shield': '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 64 64" stroke="currentColor" stroke-width="1.5" width="64" height="64"><path stroke-linecap="round" stroke-linejoin="round" d="M32 44a10 10 0 0 0 10-10v-4M32 44a10 10 0 0 1-10-10v-4m10 14v6m-6 0h12"/><path stroke-linecap="round" stroke-linejoin="round" d="M32 38a6 6 0 0 1-6-6V18a6 6 0 0 1 12 0v14a6 6 0 0 1-6 6Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M32 6C22.611 6 14.272 10.748 9 17.866A20 20 0 0 0 8 24c0 9.3 6.36 17.115 15 19.372M32 6c9.389 0 17.728 4.748 23 11.866A20 20 0 0 1 56 24c0 9.3-6.36 17.115-15 19.372M32 6v2"/><path stroke-linecap="round" stroke-linejoin="round" d="m26 28 3 3 5-5" stroke-width="2"/></svg>'
    };

    /* Map common icon class fragments to SVG keys */
    var CLASS_TO_ICON = {
        'shield': 'shield-check',
        'shield-check': 'shield-check',
        'users': 'users',
        'people': 'users',
        'dollar': 'dollar-sign',
        'currency': 'dollar-sign',
        'revenue': 'dollar-sign',
        'activity': 'activity',
        'pulse': 'activity',
        'system': 'activity',
        'file': 'file-check',
        'document': 'file-check',
        'compliance': 'file-check',
        'search': 'search',
        'bell': 'bell',
        'notification': 'bell',
        'settings': 'settings',
        'cog': 'settings',
        'gear': 'settings',
        'menu': 'menu',
        'hamburger': 'menu',
        'chart': 'chart-bar',
        'bar-chart': 'chart-bar',
        'download': 'download',
        'export': 'download',
        'user-plus': 'user-plus',
        'add-user': 'user-plus',
        'flag': 'flag',
        'home': 'home',
        'dashboard': 'home',
        'warning': 'exclamation-triangle',
        'exclamation': 'exclamation-triangle',
        'microphone': 'microphone',
        'mic': 'microphone',
        'server': 'server-stack',
        'lock': 'lock-closed',
        'check': 'check-circle',
        'cpu': 'cpu-chip',
        'play': 'play-circle',
        'signal': 'signal',
        'clipboard': 'clipboard-document-list',
        'fingerprint': 'finger-print',
        'refresh': 'arrow-path',
        'arrow-path': 'arrow-path',
        'unlock': 'lock-open',
        'x-circle': 'x-circle',
        'close-circle': 'x-circle',
        'badge': 'check-badge',
        'question': 'question-mark-circle'
    };


    /* ─── Icon Replacement Engine ──────────────────────────────────────── */

    function resolveIconKey(classNames) {
        if (!classNames) return null;
        var cls = classNames.toLowerCase();
        var keys = Object.keys(CLASS_TO_ICON);
        for (var k = 0; k < keys.length; k++) {
            if (cls.indexOf(keys[k]) !== -1) {
                return CLASS_TO_ICON[keys[k]];
            }
        }
        return null;
    }

    function fixBrokenIcons(root) {
        if (!root || !root.querySelectorAll) return;

        /* Target <i> and <span> elements with icon-related classes that
           have no SVG child (i.e. broken glyphs) */
        var selectors = [
            'i[class*="icon"]',
            'i[class*="fa-"]',
            'i[class*="bi-"]',
            'i[class*="ri-"]',
            'i[class*="heroicon"]',
            'i[class*="lucide"]',
            'span[class*="icon"]',
            'span[class*="fa-"]',
            'span[class*="bi-"]',
            'span[class*="ri-"]',
            'span[class*="heroicon"]',
            'span[class*="lucide"]'
        ];

        var elements;
        try {
            elements = root.querySelectorAll(selectors.join(','));
        } catch (e) {
            return;
        }

        for (var i = 0; i < elements.length; i++) {
            var el = elements[i];
            /* Skip if already has an SVG child */
            if (el.querySelector('svg')) continue;
            /* Skip if it has meaningful text content (not just whitespace/icon chars) */
            var text = el.textContent.trim();
            if (text.length > 2) continue;

            var key = resolveIconKey(el.className);
            if (key && ICONS[key]) {
                el.innerHTML = ICONS[key];
                el.style.display = 'inline-flex';
                el.style.alignItems = 'center';
                el.style.justifyContent = 'center';
                el.style.verticalAlign = 'middle';
                el.style.lineHeight = '0';
            }
        }
    }


    /* ─── Mobile Hamburger Toggle ──────────────────────────────────────── */

    var hamburgerInjected = false;

    function injectHamburger() {
        if (hamburgerInjected) return;
        var topbar = document.querySelector('.fi-topbar nav, .fi-topbar > div');
        if (!topbar) return;

        var existing = topbar.querySelector('.voicra-hamburger');
        if (existing) {
            hamburgerInjected = true;
            return;
        }

        var btn = document.createElement('button');
        btn.className = 'voicra-hamburger';
        btn.setAttribute('aria-label', 'Toggle sidebar navigation');
        btn.setAttribute('type', 'button');
        btn.innerHTML = ICONS['menu'];

        /* Create overlay */
        var overlay = document.createElement('div');
        overlay.className = 'voicra-sidebar-overlay';
        document.body.appendChild(overlay);

        btn.addEventListener('click', function () {
            var sidebar = document.querySelector('.fi-sidebar');
            if (!sidebar) return;
            var isOpen = sidebar.classList.toggle('voicra-sidebar-open');
            overlay.classList.toggle('active', isOpen);
            btn.innerHTML = isOpen ? ICONS['close'] : ICONS['menu'];
        });

        overlay.addEventListener('click', function () {
            var sidebar = document.querySelector('.fi-sidebar');
            if (sidebar) sidebar.classList.remove('voicra-sidebar-open');
            overlay.classList.remove('active');
            btn.innerHTML = ICONS['menu'];
        });

        topbar.insertBefore(btn, topbar.firstChild);
        hamburgerInjected = true;
    }


    /* ─── Empty State Patcher for Voice Samples Table ──────────────────── */

    function patchEmptyStates(root) {
        if (!root || !root.querySelectorAll) return;

        /* Filament empty state containers */
        var emptyStates = root.querySelectorAll('.fi-ta-empty-state');
        for (var j = 0; j < emptyStates.length; j++) {
            var es = emptyStates[j];
            /* Only patch if not already patched */
            if (es.dataset.voicraPatched) continue;

            /* Check if this is the ProtectedVoiceSample table by looking at the page URL
               or by checking for nearby heading text */
            var page = window.location.pathname;
            var isVoiceSamplePage = page.indexOf('protected-voice-sample') !== -1;

            /* Also check the heading text for "Protected Voice" */
            if (!isVoiceSamplePage) {
                var heading = es.closest('.fi-ta-ctn');
                if (heading) {
                    var pageHeading = document.querySelector('.fi-header-heading');
                    if (pageHeading && pageHeading.textContent.toLowerCase().indexOf('protected voice') !== -1) {
                        isVoiceSamplePage = true;
                    }
                }
            }

            if (isVoiceSamplePage) {
                /* Replace with custom empty state */
                es.innerHTML = '';
                es.style.display = 'flex';
                es.style.flexDirection = 'column';
                es.style.alignItems = 'center';
                es.style.justifyContent = 'center';
                es.style.padding = '48px 32px';
                es.style.textAlign = 'center';

                /* Icon container */
                var iconWrap = document.createElement('div');
                iconWrap.style.width = '64px';
                iconWrap.style.height = '64px';
                iconWrap.style.color = '#4B5563';
                iconWrap.style.marginBottom = '16px';
                iconWrap.innerHTML = ICONS['microphone-shield'];
                es.appendChild(iconWrap);

                /* Heading */
                var h = document.createElement('p');
                h.textContent = 'No protected voice samples yet';
                h.style.fontSize = '16px';
                h.style.fontWeight = '700';
                h.style.fontFamily = "'Ubuntu Sans', sans-serif";
                h.style.color = '#9CA3AF';
                h.style.margin = '0 0 8px';
                es.appendChild(h);

                /* Subtext */
                var sub = document.createElement('p');
                sub.textContent = 'Click Add Protected Voice to register your first sample';
                sub.style.fontSize = '14px';
                sub.style.color = '#6B7280';
                sub.style.margin = '0';
                sub.style.maxWidth = '360px';
                es.appendChild(sub);

                es.dataset.voicraPatched = '1';
            }
        }

        /* Also patch generic admin-empty elements inside table cells */
        var adminEmpties = root.querySelectorAll('td .admin-empty, td.admin-empty');
        for (var k = 0; k < adminEmpties.length; k++) {
            var ae = adminEmpties[k];
            if (ae.dataset.voicraPatched) continue;
            /* Leave these as-is but ensure they inherit the correct styles */
            ae.style.color = '#6B7280';
            ae.style.fontSize = '0.9rem';
            ae.dataset.voicraPatched = '1';
        }
    }


    /* ─── Protection Stats Button Icon Patch ───────────────────────────── */

    function patchProtectionStatsButton(root) {
        if (!root || !root.querySelectorAll) return;

        /* Find buttons that contain text "Protection Stats" or "Stats" */
        var buttons = root.querySelectorAll('button');
        for (var b = 0; b < buttons.length; b++) {
            var btn = buttons[b];
            var btnText = btn.textContent.trim().toLowerCase();
            if (btnText.indexOf('protection stats') !== -1 || btnText.indexOf('stats') !== -1) {
                if (btn.dataset.voicraPatched) continue;

                /* Ensure it has a chart icon */
                var svg = btn.querySelector('svg');
                if (!svg) {
                    /* Prepend chart SVG */
                    var iconSpan = document.createElement('span');
                    iconSpan.style.display = 'inline-flex';
                    iconSpan.style.alignItems = 'center';
                    iconSpan.style.marginRight = '6px';
                    iconSpan.innerHTML = ICONS['chart-bar'];
                    btn.insertBefore(iconSpan, btn.firstChild);
                }
                btn.dataset.voicraPatched = '1';
            }
        }
    }


    /* ─── Master Patch Runner ──────────────────────────────────────────── */

    function runAllPatches() {
        fixBrokenIcons(document.body);
        injectHamburger();
        patchEmptyStates(document.body);
        patchProtectionStatsButton(document.body);
    }


    /* ─── Bootstrap ────────────────────────────────────────────────────── */

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            runAllPatches();
        });
    } else {
        runAllPatches();
    }


    /* ─── MutationObserver for Livewire/Alpine re-renders ──────────────── */

    var debounceTimer = null;

    function debouncedPatch() {
        if (debounceTimer) clearTimeout(debounceTimer);
        debounceTimer = setTimeout(function () {
            runAllPatches();
        }, 150);
    }

    if (typeof MutationObserver !== 'undefined') {
        var observer = new MutationObserver(function (mutations) {
            var shouldPatch = false;
            for (var m = 0; m < mutations.length; m++) {
                if (mutations[m].addedNodes.length > 0) {
                    shouldPatch = true;
                    break;
                }
            }
            if (shouldPatch) {
                debouncedPatch();
            }
        });

        var bodyTarget = document.body || document.documentElement;
        observer.observe(bodyTarget, {
            childList: true,
            subtree: true
        });
    }


    /* ─── Livewire navigation hook ─────────────────────────────────────── */

    if (typeof Livewire !== 'undefined') {
        try {
            Livewire.hook('morph.updated', function () {
                debouncedPatch();
            });
        } catch (e) {
            /* Livewire v3 hook API may differ */
        }
    }

    /* Also listen for Livewire navigate events (SPA mode) */
    document.addEventListener('livewire:navigated', function () {
        hamburgerInjected = false;
        setTimeout(runAllPatches, 100);
    });

    /* Turbo-style navigation */
    document.addEventListener('turbo:load', function () {
        hamburgerInjected = false;
        setTimeout(runAllPatches, 100);
    });

})();
