#!/bin/bash
php artisan optimize:clear
php artisan filament:clear-cached-components || true
php artisan livewire:discover || true
echo 'Caches cleared.'
