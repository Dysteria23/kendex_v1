<?php

namespace App\Http\Controllers;

/** Kendex es un portal interno: los buscadores no deben indexarlo. */
class SeoController extends Controller
{
    public function robots()
    {
        return response("User-agent: *\nDisallow: /\n", 200, ['Content-Type' => 'text/plain']);
    }
}
