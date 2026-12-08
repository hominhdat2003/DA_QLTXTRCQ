<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('about:project', function (): void {
    $this->comment('Nong San Xanh - quan ly san pham va truy xuat nguon goc nong san.');
})->purpose('Display project information');
