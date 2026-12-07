<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1"><?= esc($facture->numero ?? 'Brouillon') ?></h1>
        <span class="badge text-bg-secondary"><?= esc($statuts[$facture->statut] ?? $facture->statut) ?></span>
    </div>
    <a href="<?= site_url('factures') ?>" class="btn btn-outline-secondary">Retour aux factures</a>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <h2 class="h5">Client</h2>
        <p class="mb-0"><?= esc($client?->nom_complet ?? "Client #{$facture->client_id}") ?></p>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h5 mb-0">Lignes de facture</h2>
    <?php if ($facture->statut === 'brouillon'): ?>
        <form action="<?= site_url("factures/{$facture->id}/emettre") ?>" method="post">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-success" <?= empty($lignes) ? 'disabled' : '' ?>>
                <i class="bi bi-send"></i> Émettre
            </button>
        </form>
    <?php endif ?>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Désignation</th>
                    <th class="text-end">Quantité</th>
                    <th class="text-end">Prix unitaire H.T.</th>
                    <th class="text-end">T.V.A.</th>
                    <th class="text-end">Total H.T.</th>
                    <?php if ($facture->statut === 'brouillon'): ?>
                        <th class="text-end">Actions</th>
                    <?php endif ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lignes as $ligne): ?>
                    <tr>
                        <td><?= esc($ligne->designation) ?></td>
                        <td class="text-end"><?= esc($ligne->quantite) ?></td>
                        <td class="text-end"><?= number_to_currency($ligne->prix_unitaire_ht, 'EUR', null, 2) ?></td>
                        <td class="text-end"><?= esc($ligne->taux_tva) ?> %</td>
                        <td class="text-end"><?= number_to_currency($ligne->total_ht, 'EUR', null, 2) ?></td>
                        <?php if ($facture->statut === 'brouillon'): ?>
                            <td class="text-end">
                                <form action="<?= site_url("factures/{$facture->id}/lignes/{$ligne->id}/delete") ?>"
                                    method="post">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash"></i> Retirer
                                    </button>
                                </form>
                            </td>
                        <?php endif ?>
                    </tr>
                <?php endforeach ?>
                <?php if (empty($lignes)): ?>
                    <tr>
                        <td colspan="<?= $facture->statut === 'brouillon' ? 6 : 5 ?>"
                            class="text-center text-muted py-4">Aucune ligne ajoutée.</td>
                    </tr>
                <?php endif ?>
            </tbody>
        </table>
    </div>
</div>

<div class="row g-4">
    <?php if ($facture->statut === 'brouillon'): ?>
        <div class="col-lg-7">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h2 class="h5 mb-3">Ajouter une ligne</h2>
                    <form action="<?= site_url("factures/{$facture->id}/lignes") ?>" method="post">
                        <?= csrf_field() ?>
                        <div class="row g-3 align-items-end">
                            <div class="col-md-8">
                                <label for="produit_id" class="form-label">Produit</label>
                                <select id="produit_id" name="produit_id" class="form-select" required>
                                    <option value="">Choisir un produit</option>
                                    <?php foreach ($produits as $produit): ?>
                                        <option value="<?= esc($produit->id) ?>"
                                            <?= (string) old('produit_id') === (string) $produit->id ? 'selected' : '' ?>>
                                            <?= esc($produit->reference . ' — ' . $produit->nom) ?>
                                        </option>
                                    <?php endforeach ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="quantite" class="form-label">Quantité</label>
                                <input type="number" id="quantite" name="quantite" class="form-control"
                                    min="1" step="1" value="<?= esc(old('quantite', '1')) ?>" required>
                            </div>
                            <div class="col-md-2 d-grid">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-plus-lg"></i> Ajouter
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endif ?>

    <div class="<?= $facture->statut === 'brouillon' ? 'col-lg-5' : 'col-lg-6 ms-auto' ?>">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <h2 class="h5 mb-3">Totaux</h2>
                <dl class="row mb-0">
                    <dt class="col-7">Total H.T.</dt>
                    <dd class="col-5 text-end"><?= number_to_currency($totaux['total_ht'], 'EUR', null, 2) ?></dd>
                    <dt class="col-7">Total T.V.A.</dt>
                    <dd class="col-5 text-end"><?= number_to_currency($totaux['total_tva'], 'EUR', null, 2) ?></dd>
                    <dt class="col-7">Total T.T.C.</dt>
                    <dd class="col-5 text-end fw-bold"><?= number_to_currency($totaux['total_ttc'], 'EUR', null, 2) ?></dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<?php if ($facture->statut === 'brouillon'): ?>
    <div class="mt-4 d-flex justify-content-end">
        <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteModal">
            <i class="bi bi-trash"></i> Supprimer
        </button>
    </div>

    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form action="<?= site_url("factures/{$facture->id}/delete") ?>" method="post" class="modal-content">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5">
                        <i class="bi bi-exclamation-triangle text-danger"></i> Confirmer la suppression
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">Supprimer ce brouillon et toutes ses lignes ?</div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash"></i> Supprimer
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php endif ?>

<?= $this->endSection() ?>
