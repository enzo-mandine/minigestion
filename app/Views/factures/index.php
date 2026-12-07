<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Factures</h1>
    <a href="<?= site_url('factures/new') ?>" class="btn btn-primary">
        <i class="bi bi-plus-lg"></i> Nouvelle facture
    </a>
</div>

<form method="get" action="<?= site_url('factures') ?>" class="mb-3">
    <div class="input-group">
        <select name="statut" class="form-select" aria-label="Filtrer par statut" style="max-width: 180px">
            <option value="">Tous les statuts</option>
            <?php foreach ($statuts as $valeur => $libelle): ?>
                <option value="<?= esc($valeur) ?>" <?= $statut === $valeur ? 'selected' : '' ?>>
                    <?= esc($libelle) ?>
                </option>
            <?php endforeach ?>
        </select>
        <input type="search" name="q" class="form-control"
            placeholder="Rechercher un numéro ou un client." value="<?= esc($q) ?>">
        <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
        <?php if ($q !== '' || $statut !== ''): ?>
            <a href="<?= site_url('factures') ?>" class="btn btn-outline-secondary">Réinitialiser</a>
        <?php endif ?>
    </div>
</form>

<?php
$couleursStatuts = [
    'brouillon' => 'secondary',
    'emise' => 'primary',
    'payee' => 'success',
    'annulee' => 'danger',
];
?>

<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Numéro</th>
                    <th>Client</th>
                    <th>Date</th>
                    <th class="text-end">T.T.C.</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($factures as $facture): ?>
                    <?php
                    $nomClient = trim(($facture->client_prenom ?? '') . ' ' . ($facture->client_nom ?? ''));
                    $numero = $facture->numero ?: 'Brouillon';
                    ?>
                    <tr>
                        <td class="fw-semibold font-monospace"><?= esc($numero) ?></td>
                        <td><?= esc($nomClient) ?></td>
                        <td>
                            <?= $facture->date_emission
                                ? esc($facture->date_emission->format('d/m/Y'))
                                : '—' ?>
                        </td>
                        <td class="text-end"><?= number_to_currency($facture->total_ttc, 'EUR', null, 2) ?></td>
                        <td>
                            <span class="badge text-bg-<?= esc($couleursStatuts[$facture->statut] ?? 'secondary') ?>">
                                <?= esc($statuts[$facture->statut] ?? $facture->statut) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach ?>
                <?php if (empty($factures)): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">Aucune facture trouvée.</td>
                    </tr>
                <?php endif ?>
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">
    <?= $pager->only(['q', 'statut'])->links('default', 'bootstrap') ?>
</div>

<?= $this->endSection() ?>