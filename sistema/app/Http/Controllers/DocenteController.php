<?php

namespace App\Http\Controllers;

use App\Models\Docente;

class DocenteController extends Controller
{
    public function index()
    {
        $docentes = Docente::with('grupos')->orderBy('apellidos')->get();
        return view('docentes', compact('docentes'));
    }
}