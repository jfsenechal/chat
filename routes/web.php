<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Converse\Facades\Converse;

Route::view('/', 'welcome');

Route::get('chat', fn (Request $request) => view('chat', [
    'chat' => Converse::chat('assistant', new: $request->session()->has('new_conversation')),
]))->name('chat');

Route::post('chat/new', fn () => to_route('chat')->with('new_conversation', true))->name('chat.new');
