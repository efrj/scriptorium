<?php

declare(strict_types=1);

/** @var Yiisoft\View\WebView $this */
/** @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator */

$this->setTitle('Sobre o Projeto');
$this->setParameter('metaDescription', 'Conheça o Scriptorium: plataforma gratuita e de código aberto para leitura e estudo comparativo da Bíblia com 75 traduções.');
$this->setParameter('canonicalPath', $urlGenerator->generate('site.about'));
?>

<div class="container-xl">
    <!-- Hero Section -->
    <section class="about-hero reader-container p-4 p-lg-5 mb-4">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <div class="d-inline-flex align-items-center gap-2 mb-3">
                    <span class="about-brand-icon d-inline-flex align-items-center justify-content-center rounded-3">
                        <i class="bi bi-book-half fs-3"></i>
                    </span>
                    <span class="badge bg-primary-subtle text-primary-emphasis rounded-pill px-3 py-2 fw-semibold">
                        <i class="bi bi-code-slash me-1"></i> Código Aberto &bull; Licença MIT
                    </span>
                </div>
                <h1 class="h2 fw-bold mb-3">Sobre o Scriptorium</h1>
                <p class="lead mb-3">
                    O <strong>Scriptorium</strong> é uma plataforma gratuita e de código aberto dedicada à leitura, pesquisa e estudo comparativo das Sagradas Escrituras.
                </p>
                <p class="text-muted mb-4">
                    Projetado para oferecer uma experiência rápida, limpa e confortável em qualquer dispositivo, o Scriptorium reúne dezenas de traduções históricas e contemporâneas em um só lugar — permitindo alternar facilmente entre idiomas, comparar versões lado a lado e localizar passagens em segundos.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= htmlspecialchars($urlGenerator->generate('bible.index')) ?>" class="btn btn-primary">
                        <i class="bi bi-book me-1"></i> Abrir Leitor
                    </a>
                    <a href="https://github.com/efrj/scriptorium" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary about-github-btn">
                        <i class="bi bi-github me-1"></i> Ver no GitHub
                    </a>
                    <a href="mailto:contato@scriptorium.sbs" class="btn btn-outline-secondary">
                        <i class="bi bi-envelope me-1"></i> contato@scriptorium.sbs
                    </a>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="row g-3">
                    <div class="col-6">
                        <div class="about-stat-card p-3 rounded-3 text-center h-100">
                            <div class="fs-3 fw-bold text-primary">75</div>
                            <div class="small text-muted">Traduções e versões</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="about-stat-card p-3 rounded-3 text-center h-100">
                            <div class="fs-3 fw-bold text-primary">73</div>
                            <div class="small text-muted">Livros disponíveis</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="about-stat-card p-3 rounded-3 text-center h-100">
                            <div class="fs-3 fw-bold text-primary">2,1M+</div>
                            <div class="small text-muted">Versículos indexados</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="about-stat-card p-3 rounded-3 text-center h-100">
                            <div class="fs-3 fw-bold text-primary">3</div>
                            <div class="small text-muted">Temas de leitura</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Key Features -->
    <section class="mb-4">
        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="reader-container p-4 h-100">
                    <div class="about-feature-icon mb-3">
                        <i class="bi bi-book fs-4"></i>
                    </div>
                    <h2 class="h6 fw-bold mb-2">Leitor Individual</h2>
                    <p class="small text-muted mb-0">
                        Navegação ágil por tradução, livro, capítulo e versículo, com botões de capítulo anterior/próximo e cópia rápida de versículos com referência formatada.
                    </p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="reader-container p-4 h-100">
                    <div class="about-feature-icon mb-3">
                        <i class="bi bi-columns-gap fs-4"></i>
                    </div>
                    <h2 class="h6 fw-bold mb-2">Comparador Multi-Versão</h2>
                    <p class="small text-muted mb-0">
                        Compare até 3 traduções simultaneamente em colunas paralelas sincronizadas ou em exibição versículo a versículo para aprofundar seus estudos.
                    </p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="reader-container p-4 h-100">
                    <div class="about-feature-icon mb-3">
                        <i class="bi bi-search fs-4"></i>
                    </div>
                    <h2 class="h6 fw-bold mb-2">Busca Textual</h2>
                    <p class="small text-muted mb-0">
                        Encontre palavras, expressões e referências em qualquer uma das 75 traduções disponíveis com destaque visual nos termos encontrados.
                    </p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="reader-container p-4 h-100">
                    <div class="about-feature-icon mb-3">
                        <i class="bi bi-palette fs-4"></i>
                    </div>
                    <h2 class="h6 fw-bold mb-2">Conforto Visual</h2>
                    <p class="small text-muted mb-0">
                        Alterne entre os temas Claro, Sépia (ideal para leituras longas) e Noturno, além de ajustar o tamanho da fonte conforme sua preferência.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Open Source & Collaboration Highlight -->
    <section class="about-collab-card reader-container p-4 p-lg-5 mb-4">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <i class="bi bi-github fs-4"></i>
                    <span class="text-uppercase small fw-bold letter-spacing-1 text-primary">GitHub &amp; Colaboração Aberta</span>
                </div>
                <h2 class="h3 fw-bold mb-3">Propostas de melhorias e colaboração são muito bem-vindas!</h2>
                <p class="mb-3">
                    O <strong>Scriptorium</strong> é mantido de forma aberta no GitHub sob a <strong>Licença MIT</strong>. Acreditamos que a plataforma cresce e melhora com a participação da comunidade — seja com novas ideias, correções de texto, traduções adicionais ou melhorias técnicas.
                </p>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="d-flex align-items-start gap-2">
                            <i class="bi bi-lightbulb text-warning fs-5 flex-shrink-0 mt-1"></i>
                            <div class="small">
                                <strong>Proponha melhorias</strong>
                                <div class="text-muted">Sugira novos recursos, ajustes de usabilidade ou novas traduções da Bíblia.</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="d-flex align-items-start gap-2">
                            <i class="bi bi-bug text-danger fs-5 flex-shrink-0 mt-1"></i>
                            <div class="small">
                                <strong>Reporte correções</strong>
                                <div class="text-muted">Encontrou erro de digitação em um versículo ou algum problema? Abra uma Issue.</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="d-flex align-items-start gap-2">
                            <i class="bi bi-git text-primary fs-5 flex-shrink-0 mt-1"></i>
                            <div class="small">
                                <strong>Contribua com código</strong>
                                <div class="text-muted">Faça um fork do repositório e envie um Pull Request com sua contribuição.</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="https://github.com/efrj/scriptorium" target="_blank" rel="noopener noreferrer" class="btn btn-dark">
                        <i class="bi bi-github me-1"></i> Repositório no GitHub
                    </a>
                    <a href="https://github.com/efrj/scriptorium/issues" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary">
                        <i class="bi bi-chat-square-text me-1"></i> Propor Melhoria / Abrir Issue
                    </a>
                    <a href="https://github.com/efrj/scriptorium/pulls" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary">
                        <i class="bi bi-git me-1"></i> Enviar Pull Request
                    </a>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="about-repo-box p-4 rounded-3">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <i class="bi bi-github fs-3"></i>
                        <div>
                            <div class="fw-bold">efrj/scriptorium</div>
                            <div class="small text-muted">Repositório oficial</div>
                        </div>
                    </div>
                    <p class="small text-muted mb-3">
                        Acesse o código-fonte completo, acompanhe as atualizações, consulte a documentação técnica e participe das discussões do projeto.
                    </p>
                    <a href="https://github.com/efrj/scriptorium" target="_blank" rel="noopener noreferrer" class="small fw-semibold text-decoration-none d-inline-flex align-items-center gap-1">
                        github.com/efrj/scriptorium <i class="bi bi-box-arrow-up-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Technologies, Sources & Contact -->
    <section class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="reader-container p-4 h-100">
                <h2 class="h5 fw-bold mb-3">
                    <i class="bi bi-layers me-2 text-primary"></i>Tecnologias e Fontes dos Textos
                </h2>
                <p class="small text-muted mb-3">
                    Construído com foco em simplicidade, desempenho e compatibilidade com múltiplos bancos de dados:
                </p>
                <div class="d-flex flex-wrap gap-2 mb-4">
                    <span class="badge bg-secondary-subtle text-secondary-emphasis px-3 py-2">PHP 8.2+</span>
                    <span class="badge bg-secondary-subtle text-secondary-emphasis px-3 py-2">Yii 3 Framework</span>
                    <span class="badge bg-secondary-subtle text-secondary-emphasis px-3 py-2">Bootstrap 5.3</span>
                    <span class="badge bg-secondary-subtle text-secondary-emphasis px-3 py-2">PostgreSQL / MySQL / SQLite</span>
                </div>
                <p class="small text-muted mb-2">
                    Os textos bíblicos foram consolidados a partir de iniciativas abertas e repositórios públicos, incluindo:
                </p>
                <ul class="small text-muted mb-0 ps-3">
                    <li><a href="https://github.com/Githeus/biblia-catolica-sql" target="_blank" rel="noopener noreferrer" class="text-decoration-none">Githeus/biblia-catolica-sql</a> (Edição Ave Maria)</li>
                    <li><a href="https://github.com/damarals/biblias" target="_blank" rel="noopener noreferrer" class="text-decoration-none">damarals/biblias</a> (Traduções em português)</li>
                    <li><a href="https://github.com/seven1m/open-bibles" target="_blank" rel="noopener noreferrer" class="text-decoration-none">seven1m/open-bibles</a> (Traduções internacionais em domínio público e licenças livres)</li>
                    <li><a href="https://www.sydney.eti.br/a-biblia-em-sql-mysql-em-13-versoes/" target="_blank" rel="noopener noreferrer" class="text-decoration-none">Sydney.eti.br</a> (Base SQL em 13 versões)</li>
                </ul>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="reader-container p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <h2 class="h5 fw-bold mb-3">
                        <i class="bi bi-envelope-paper me-2 text-primary"></i>Contato
                    </h2>
                    <p class="small text-muted mb-4">
                        Tem alguma dúvida, sugestão de parceria, pedido de nova tradução ou prefere falar diretamente conosco? Entre em contato por e-mail ou pelos canais do projeto no GitHub.
                    </p>
                    <div class="about-contact-item d-flex align-items-center gap-3 p-3 rounded-3 mb-3">
                        <i class="bi bi-envelope-fill fs-4 text-primary"></i>
                        <div>
                            <div class="small text-muted">E-mail de contato</div>
                            <a href="mailto:contato@scriptorium.sbs" class="fw-semibold text-decoration-none">
                                contato@scriptorium.sbs
                            </a>
                        </div>
                    </div>
                    <div class="about-contact-item d-flex align-items-center gap-3 p-3 rounded-3">
                        <i class="bi bi-github fs-4"></i>
                        <div>
                            <div class="small text-muted">Repositório e Issues</div>
                            <a href="https://github.com/efrj/scriptorium" target="_blank" rel="noopener noreferrer" class="fw-semibold text-decoration-none">
                                github.com/efrj/scriptorium
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
