<?php

namespace App\Http\Controllers;

class PageController extends Controller
{
    public function apropos()
    {
        return view('pages.apropos');
    }

    public function contact()
    {
        return view('pages.contact');
    }

    public function mentions()
    {
        return view('pages.mentions');
    }

    public function cgv()
    {
        return view('pages.cgv');
    }

    public function confidentialite()
    {
        return view('pages.confidentialite');
    }
}
