<?php

namespace App\Controllers;

use App\Entities\Facture;
use App\Exceptions\FacturationException;
use App\Models\ClientModel;
use App\Models\FactureLigneModel;
use App\Models\FactureModel;
use App\Models\ProduitModel;
use App\Services\Facturation;
use CodeIgniter\Exceptions\PageNotFoundException;

class Factures extends BaseController
{
    private const STATUTS = [
        'brouillon' => 'Brouillon',
        'emise' => 'Émise',
        'payee' => 'Payée',
        'annulee' => 'Annulée',
    ];

    private Facturation $facturation;
    private ClientModel $clients;
    private FactureModel $factures;
    private FactureLigneModel $lignes;
    private ProduitModel $produits;

    public function __construct()
    {
        $this->clients = model(ClientModel::class);
        $this->factures = model(FactureModel::class);
        $this->lignes = model(FactureLigneModel::class);
        $this->produits = model(ProduitModel::class);

        $this->facturation = new Facturation(
            $this->clients,
            $this->factures,
            $this->lignes,
            $this->produits,
        );
    }

    private function findOrFail(int $id): Facture
    {
        return $this->factures->find($id)
            ?? throw PageNotFoundException::forPageNotFound("Facture #$id introuvable.");
    }

    public function index(): string
    {
        $q = trim((string) $this->request->getGet('q'));
        $statut = (string) $this->request->getGet('statut');
        if (! array_key_exists($statut, self::STATUTS)) {
            $statut = '';
        }

        $this->factures
            ->select('factures.*, clients.nom AS client_nom, clients.prenom AS client_prenom')
            ->join('clients', 'clients.id = factures.client_id');
        if ($q !== '') {
            $this->factures
                ->groupStart()
                ->like('factures.numero', $q)
                ->orLike('clients.nom', $q)
                ->orLike('clients.prenom', $q)
                ->orLike('clients.email', $q)
                ->groupEnd();
        }
        if ($statut !== '') {
            $this->factures->where('factures.statut', $statut);
        }

        $factures = $this->factures
            ->orderBy('factures.created_at', 'DESC')
            ->paginate(10);

        return view('factures/index', [
            'title' => 'Factures',
            'factures' => $factures,
            'pager' => $this->factures->pager,
            'q' => $q,
            'statut' => $statut,
            'statuts' => self::STATUTS,
        ]);
    }

    public function new(): string
    {
        return view('factures/form', [
            'title' => 'Nouvelle facture',
            'clients' => $this->clients->orderBy('nom')->findAll(),
        ]);
    }

    public function create()
    {
        try {
            $factureId = $this->facturation->creer((int) $this->request->getPost('client_id'));
        } catch (FacturationException $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->to("factures/$factureId")
            ->with('success', 'Brouillon créé.');
    }

    public function show(int $id): string
    {
        $facture = $this->findOrFail($id);
        $lignes = $this->lignes->where('facture_id', $id)->findAll();
        $totaux = $facture->statut === 'brouillon'
            ? $this->facturation->calculerTotauxLignes($lignes)
            : [
                'total_ht' => $facture->total_ht,
                'total_tva' => $facture->total_tva,
                'total_ttc' => $facture->total_ttc,
            ];

        return view('factures/show', [
            'title' => $facture->numero ?? 'Brouillon',
            'facture' => $facture,
            'client' => $this->clients->withDeleted()->find($facture->client_id),
            'lignes' => $lignes,
            'produits' => $facture->statut === 'brouillon'
                ? $this->produits->where('actif', 1)->orderBy('nom')->findAll()
                : [],
            'totaux' => $totaux,
            'statuts' => self::STATUTS,
        ]);
    }

    public function ajouterLigne(int $id)
    {
        try {
            $this->facturation->ajouterLigne(
                $id,
                (int) $this->request->getPost('produit_id'),
                (int) $this->request->getPost('quantite'),
            );
        } catch (FacturationException $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->to("factures/$id")->with('success', 'Ligne ajoutée.');
    }

    public function retirerLigne(int $factureId, int $ligneId)
    {
        try {
            $this->facturation->retirerLigne($ligneId, $factureId);
        } catch (FacturationException $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }

        return redirect()->to("factures/$factureId")->with('success', 'Ligne retirée.');
    }

    public function emettre(int $id)
    {
        try {
            $this->facturation->emettre($id);
        } catch (FacturationException $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->to("factures/$id")
            ->with('success', 'Facture émise.');
    }

    public function delete(int $id)
    {
        try {
            $this->facturation->supprimer($id);
        } catch (FacturationException $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }

        return redirect()->to('factures')->with('success', 'Brouillon supprimé.');
    }
}
