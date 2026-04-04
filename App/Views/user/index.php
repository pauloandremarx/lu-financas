<?= $this->layout('layout/base') ?>

<?= $this->start('mainContent') ?>
<section class="uk-container uk-margin-large-top" uk-height-viewport="expand: true">
  <ul class="uk-breadcrumb">
    <li><a href="<?= $this->path_for('admin') ?>">Admin</a></li>
    <li><span>Notícias</span></li>
  </ul>
  <div class="uk-flex uk-flex-between uk-flex-middle uk-margin-large-top">
    <h2>Notícias</h2>
    <a href="<?= $this->path_for('adm_noticias.create') ?>" class="uk-button uk-button-primary">
      Adicionar Notícia
    </a>
  </div>
  <div class="uk-margin-medium-top" uk-grid>
    <?php if (!empty($noticias)) : ?>
      <?php foreach ($noticias as $noticia) : ?>
        <div class="uk-width-1-3@s uk-padding">
          <div class="uk-card uk-card-default">
            <div class="uk-card-media-top uk-flex uk-flex-center">
              <img src="<?= $this->base_path() ?>uploads/<?= $noticia['thumb'] ?>" alt="Imagem da Notícia" style="max-width:200px;">
            </div>
            <div class="uk-card-body">
              <h3><?= $noticia['titulo'] ?></h3>
              <p><strong>Autor:</strong> <?= $noticia['autor'] ?></p>
              <p><strong>Categoria:</strong> <?= $noticia['categoria'] ?></p>
              <p><?= $noticia['descricao'] ?></p>
              <?php if (!empty($noticia['lingua'])): ?>
                <p><strong>Língua:</strong> <?= $noticia['lingua'] ?></p>
              <?php endif; ?>
              <?php if (!empty($noticia['publicado']) && $noticia['publicado'] == 1): ?>
                <p class="uk-alert-success uk-text-center">Ativado</p>
              <?php else: ?>
                <p class="uk-alert-danger uk-text-center">Desativado</p>
              <?php endif; ?>
            </div>
            <div class="uk-card-footer">
              <div class="uk-grid uk-child-width-1-2">
                <div>
                  <a href="<?= $this->path_for('adm_noticias.update', ['id' => $noticia['id']]) ?>">
                    <button class="uk-button uk-button-default">Editar</button>
                  </a>
                </div>
                <div>
                  <form action="<?= $this->path_for('adm_noticias.delete') ?>" method="POST" onsubmit="return confirm('Tem certeza que deseja apagar a notícia <?= $noticia['titulo'] ?>?');">
                    <input type="hidden" name="_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="id" value="<?= $noticia['id'] ?>">
                    <button type="submit" class="uk-button uk-button-danger">Apagar</button>
                  </form>
                </div>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <p class="uk-text-center">Nenhuma notícia cadastrada.</p>
    <?php endif; ?>
  </div>
</section>
<?= $this->stop() ?>
