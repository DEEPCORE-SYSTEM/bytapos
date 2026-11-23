<?php

namespace App\Http\Controllers\Restaurant;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

class RestaurantController extends Controller
{
    public function index()
    {
        return view('restaurant::index');
    }

    public function create()
    {
        return view('restaurant::create');
    }

    public function store(Request $request) {}

    public function show()
    {
        return view('restaurant::show');
    }

    public function edit()
    {
        return view('restaurant::edit');
    }

    public function update(Request $request) {}

    public function destroy() {}
}
