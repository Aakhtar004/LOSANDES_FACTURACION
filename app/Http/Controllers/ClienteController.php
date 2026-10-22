<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use Illuminate\Http\Request;

class ClienteController extends Controller
{
    public function index(Request $request)
    {
        $query = Cliente::where('estado', 1);

        if ($request->filled('search_term')) {
            $query->where('nombre_cliente', 'LIKE', '%' . $request->search_term . '%');
        }

        $sortBy = $request->get('sort_by', 'nombre_cliente');
        $sortOrder = $request->get('sort_order', 'asc');
        $allowedSorts = ['nombre_cliente', 'created_at'];
        if (!in_array($sortBy, $allowedSorts)) $sortBy = 'nombre_cliente';

        $query->orderBy($sortBy, $sortOrder);

        $clientes = $query->paginate(10)->withQueryString();

        return view('clientes.index', compact('clientes'));
    }

    public function create()
    {
        return view('clientes.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre_cliente' => 'required|string|max:255',
            'ruc_cliente' => 'required|string|max:20|unique:tb_clientes,ruc_cliente',
        ]);

        Cliente::create($request->all());

        return redirect()->route('clientes.index')->with('success', 'Cliente creado correctamente.');
    }

    public function edit(Cliente $cliente)
    {
        return view('clientes.edit', compact('cliente'));
    }

    public function update(Request $request, Cliente $cliente)
    {
        $request->validate([
            'nombre_cliente' => 'required|string|max:255',
            'ruc_cliente' => 'required|string|max:20|unique:tb_clientes,ruc_cliente,'.$cliente->id_cliente.',id_cliente',
        ]);

        $cliente->update($request->all());

        return redirect()->route('clientes.index')->with('success', 'Cliente actualizado correctamente.');
    }

    public function destroy(Cliente $cliente)
    {
        $cliente->estado = 0; // Soft Delete Lógico
        $cliente->save();

        return redirect()->route('clientes.index')->with('success', 'Cliente desactivado correctamente.');
    }
}
