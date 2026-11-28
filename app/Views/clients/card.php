<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<?php
$labels = [
    'nom'        => 'Nom',
    'prenom'     => 'Prénom',
    'email'      => 'Email',
    'telephone'  => 'Téléphone',
    'entreprise' => 'Entreprise',
    'ville'      => 'Ville',
    'created_at' => 'Date de création',
    'updated_at' => 'Dernière modification',
];
?>

<div class="container my-4">
    <div class="card shadow-sm mx-auto w-75">
        <div class="card-header bg-white">
            <h5 class="mb-0"><?= esc($title) ?></h5>
        </div>

        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-4 text-muted text-capitalize"><?= esc($labels['nom']) ?></dt>
                <dd class="col-sm-8"><?= esc($client->nom) ?></dd>
            </dl>

            <dl class="row mb-0">
                <dt class="col-sm-4 text-muted text-capitalize"><?= esc($labels['prenom']) ?></dt>
                <dd class="col-sm-8"><?= esc($client->prenom ?? '') ?></dd>
            </dl>

            <dl class="row mb-0">
                <dt class="col-sm-4 text-muted text-capitalize"><?= esc($labels['email']) ?></dt>
                <dd class="col-sm-8"><?= esc($client->email) ?></dd>
            </dl>

            <dl class="row mb-0">
                <dt class="col-sm-4 text-muted text-capitalize"><?= esc($labels['telephone']) ?></dt>
                <dd class="col-sm-8"><?= esc($client->telephone ?? '') ?></dd>
            </dl>

            <dl class="row mb-0">
                <dt class="col-sm-4 text-muted text-capitalize"><?= esc($labels['entreprise']) ?></dt>
                <dd class="col-sm-8"><?= esc($client->entreprise ?? '') ?></dd>
            </dl>

            <dl class="row mb-0">
                <dt class="col-sm-4 text-muted text-capitalize"><?= esc($labels['ville']) ?></dt>
                <dd class="col-sm-8"><?= esc($client->ville ?? '') ?></dd>
            </dl>

            <dl class="row mb-0">
                <dt class="col-sm-4 text-muted text-capitalize"><?= esc($labels['created_at']) ?></dt>
                <dd class="col-sm-8"><?= esc($client->created_at?->format('d/m/Y à H:i') ?? '—') ?></dd>
            </dl>

            <dl class="row mb-0">
                <dt class="col-sm-4 text-muted text-capitalize"><?= esc($labels['updated_at']) ?></dt>
                <dd class="col-sm-8"><?= esc($client->updated_at?->format('d/m/Y à H:i') ?? '—') ?></dd>
            </dl>
        </div>

        <div class="card-footer bg-white text-end">
            <a href="<?= site_url('clients/' . $client->id . '/edit') ?>" class="btn btn-primary">
                Modifier
            </a>
            <a href="<?= previous_url() ?? site_url('clients') ?>" class="btn btn-outline-secondary">Fermer</a>
        </div>
    </div>
</div>

<?= $this->endSection() ?>