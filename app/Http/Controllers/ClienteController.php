<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use Illuminate\Http\Request;

class ClienteController extends Controller
{
    public function index(Request $request)
    {
        $query = Cliente::query()->withCount('facturas');

        if ($request->filled('search_term')) {
            $query->where(fn ($q) => $q->where('nombre_cliente', 'like', '%'.$request->search_term.'%')->orWhere('ruc_cliente', 'like', '%'.$request->search_term.'%'));
        }

        $sortBy = $request->get('sort_by', 'nombre_cliente');
        $sortOrder = $request->get('sort_order') === 'desc' ? 'desc' : 'asc';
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

    public function store(\App\Http\Requests\ClienteRequest $request)
    {
        Cliente::create($request->validated());

        return redirect()->route('clientes.index')->with('success', 'Cliente creado correctamente.');
    }

    public function edit(Cliente $cliente)
    {
        return view('clientes.edit', compact('cliente'));
    }

    public function update(\App\Http\Requests\ClienteRequest $request, Cliente $cliente)
    {
        $cliente->update($request->validated());

        return redirect()->route('clientes.index')->with('success', 'Cliente actualizado correctamente.');
    }

    public function show(Cliente $cliente)
    {
        return redirect()->route('clientes.edit', $cliente);
    }

    public function reactivar(Cliente $cliente)
    {
        $cliente->update(['estado'=>1]);
        return redirect()->route('clientes.index')->with('success', 'Cliente reactivado.');
    }
    public function destroy(Cliente $cliente)
    {
        $cliente->estado = 0; // Soft Delete Lógico
        $cliente->save();

        return redirect()->route('clientes.index')->with('success', 'Cliente desactivado correctamente.');
    }
}
