<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Storage prefix
    |--------------------------------------------------------------------------
    |
    | Every object Auntiedote writes to the shared Hetzner bucket lives under
    | this prefix. Keys are built as:
    |   {prefix}/intake/{batch}/...
    |   {prefix}/renders/{batch}/{platform}/...
    |   {prefix}/brands/{brand}/...
    |   {prefix}/styles/{style}/...
    | Everything is private; nothing is ever public-read.
    |
    */

    'storage_prefix' => 'clients/auntiedote',

    /*
    |--------------------------------------------------------------------------
    | Curated fonts
    |--------------------------------------------------------------------------
    |
    | A deliberately short list of bundled open-license fonts for burned-in text
    | (heading / caption). A huge font dropdown is overwhelming. Keys are stored
    | on styles; `css` drives the editor's live preview (@font-face families in
    | app.css); `file` is the TTF the render pipeline draws with, in public/fonts.
    |
    */

    'fonts' => [
        'poppins' => ['label' => 'Poppins', 'css' => "'AuntPoppins', ui-sans-serif, sans-serif", 'file' => 'Poppins-SemiBold.ttf'],
        'inter' => ['label' => 'Inter', 'css' => "'AuntInter', ui-sans-serif, sans-serif", 'file' => 'Inter-SemiBold.ttf'],
        'lora' => ['label' => 'Lora', 'css' => "'AuntLora', ui-serif, serif", 'file' => 'Lora-SemiBold.ttf'],
        'bebas' => ['label' => 'Bebas Neue', 'css' => "'AuntBebas', ui-sans-serif, sans-serif", 'file' => 'BebasNeue-Regular.ttf'],
    ],

];

