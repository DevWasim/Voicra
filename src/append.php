<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$service = app(\App\Services\PersonaRAGService::class);
$persona = \App\Models\Persona::first();
if (!$persona) die("No persona");
$res = $service->generateResponse($persona, "Hello testing LLM failure");
echo json_encode($res, JSON_PRETTY_PRINT);
$css = "
/* PREMIUM SaaS OVERRIDE v4 - THE DEFINITIVE LAYOUT FIX */
@media (min-width: 1024px) {
    /* 
       Filament natively puts the sidebar AFTER the main content in the DOM.
       We MUST use flex-row-reverse so the sidebar appears on the LEFT!
    */
    .fi-layout { 
        display: flex !important; 
        flex-direction: row-reverse !important; 
        align-items: stretch !important; 
        width: 100vw !important; 
        height: 100vh !important; 
        overflow: hidden !important; 
    }
    
    /* Sidebar goes into the normal flex flow */
    .fi-sidebar, aside.fi-sidebar { 
        position: relative !important; /* NOT fixed */
        display: flex !important; 
        flex-direction: column !important; 
        flex-shrink: 0 !important; 
        width: 17rem !important; 
        height: 100vh !important; 
        z-index: 40 !important; 
        border-right: 1px solid #1e293b !important; 
        background: #0f172a !important; 
        transform: none !important; 
    }
    
    /* Main container takes remaining width */
    .fi-main-ctn { 
        position: relative !important;
        width: auto !important; /* Override w-screen */
        flex: 1 1 0% !important; 
        display: flex !important; 
        flex-direction: column !important; 
        padding-left: 0 !important; /* Eliminate Filament's sidebar offset padding */
        padding-inline-start: 0 !important;
        margin-left: 0 !important; 
        height: 100vh !important; 
        overflow-y: auto !important; 
        overflow-x: hidden !important; 
        background: #f8fafc !important; 
    }
}

/* Base Aesthetics */
.fi-sidebar-item { margin-bottom: 0.25rem !important; }
.fi-sidebar-item > a, .fi-sidebar-item > button { 
    display: flex !important; 
    align-items: center !important; 
    gap: 0.75rem !important; 
    padding: 0.65rem 1rem !important; 
    min-height: 2.75rem !important; 
    color: #cbd5e1 !important; 
    border-radius: 0.5rem !important; 
    font-size: 0.875rem !important; 
    font-weight: 500 !important; 
    transition: all 0.2s ease !important; 
}
.fi-sidebar-item > a:hover, .fi-sidebar-item > button:hover { 
    background: rgba(255,255,255,0.05) !important; 
    color: #f8fafc !important; 
}
.fi-sidebar-item-active > a { 
    background: #4f46e5 !important; 
    color: #ffffff !important; 
    font-weight: 600 !important; 
}
.fi-sidebar-item-icon { 
    display: flex !important; 
    align-items: center !important; 
    justify-content: center !important; 
    width: 1.25rem !important; 
    height: 1.25rem !important; 
    flex-shrink: 0 !important; 
    color: #94a3b8 !important; 
}
.fi-sidebar-item-icon svg { width: 1.25rem !important; height: 1.25rem !important; }
";

file_put_contents('/var/www/public/build/assets/theme-i8WG10WX.css', "\n" . $css, FILE_APPEND);
echo "CSS Appended successfully.";

