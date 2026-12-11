<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('about:app', function () {
    $this->comment('Aplicação de comentários Laravel 13 + Vue 3.');
})->purpose('Exibe informações básicas da aplicação');
