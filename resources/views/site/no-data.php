<?php

declare(strict_types=1);

/** @var Yiisoft\View\WebView $this */

$this->setTitle('Dados bíblicos não disponíveis');
?>

<div class="container-xl">
    <div class="alert alert-warning text-center my-5 py-5">
        <i class="bi bi-database-exclamation display-4 d-block mb-3"></i>
        <h2 class="h4">Nenhum dado bíblico encontrado</h2>
        <p class="mb-0">
            O banco de dados está vazio ou indisponível no momento.
            Se você administra esta instalação, importe os dados com
            <code>php yii bible/import</code> e tente novamente.
        </p>
    </div>
</div>
