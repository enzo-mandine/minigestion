<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<h1 class="h3 mb-4">Nouvelle facture</h1>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <form action="<?= site_url('factures') ?>" method="post">
            <?= csrf_field() ?>

            <label for="client_id" class="form-label">Client</label>
            <select id="client_id" name="client_id" class="form-select" required>
                <option value="">Choisir un client</option>
                <?php foreach ($clients as $client): ?>
                    <option value="<?= esc($client->id) ?>"
                        <?= (string) old('client_id') === (string) $client->id ? 'selected' : '' ?>>
                        <?= esc($client->nom_complet) ?>
                    </option>
                <?php endforeach ?>
            </select>

            <div class="mt-4 d-flex gap-2 justify-content-end">
                <button class="btn btn-primary" type="submit">
                    <i class="bi bi-check-lg"></i> Créer le brouillon
                </button>
                <a href="<?= site_url('factures') ?>" class="btn btn-outline-secondary">Annuler</a>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>
