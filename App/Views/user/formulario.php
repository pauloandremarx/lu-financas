<!-- arquivo: noticias/formulario.php -->
<?php
$imagemBannerError = $this->getFlash('banner');
$imagemThumbError  = $this->getFlash('thumb');
$message           = $this->getFlash('message');
?>

<?= $this->layout('layout/base') ?>

<!-- Javascript Header -->
<?= $this->start('javascript_header') ?>
<link rel="stylesheet" href="https://uicdn.toast.com/editor/latest/toastui-editor.min.css" />
<!-- Caso deseje usar CKEditor hospedado localmente, ajuste o caminho abaixo -->
<script src="<?= $this->base_path() ?>libs/ckeditor/ckeditor.js"></script>
<?= $this->end() ?>

<!-- Main Content -->
<?= $this->start('mainContent') ?>
<section class="uk-container uk-margin-large-top" uk-height-viewport="expand: true">
  <ul class="uk-breadcrumb">
    <li><a href="<?= $this->path_for('admin') ?>">Admin</a></li>
    <li><a href="<?= $this->path_for('adm_noticias') ?>">Notícias</a></li>
    <li>
      <span><?= (isset($noticia) && $noticia) ? 'Editar Notícia' : 'Adicionar Notícia' ?></span>
    </li>
  </ul>
  <div class="uk-flex uk-flex-between uk-flex-middle uk-margin-large-top">
    <h2><?= (isset($noticia) && $noticia) ? 'Editar Notícia' : 'Adicionar Notícia' ?></h2>
  </div>

  <?php if ($message): ?>
    <div class="uk-alert uk-alert-success"><?= $message ?></div>
  <?php endif; ?>

  <!-- Formulário dividido em seções -->
  <form class="uk-margin-medium-top" action="<?= $action_url ?>" method="POST" enctype="multipart/form-data" id="formNoticia" name="formNoticia">
    <input type="hidden" name="_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
    <fieldset class="uk-fieldset">
      <!-- Campos Textuais -->
      <div class="uk-margin">
        <p class="title_form">Título:</p>
        <input class="uk-input" type="text" name="titulo" 
               value="<?= isset($noticia) ? $noticia->titulo : '' ?>" 
               placeholder="Informe o título da notícia">
      </div>

      <div class="uk-margin">
        <p class="title_form">Autor:</p>
        <input class="uk-input" type="text" name="autor" 
               value="<?= isset($noticia) ? $noticia->autor : '' ?>" 
               placeholder="Informe o autor">
      </div>

      <div class="uk-margin">
        <p class="title_form">Categoria:</p>
        <input class="uk-input" type="text" name="categoria" 
               value="<?= isset($noticia) ? $noticia->categoria : '' ?>" 
               placeholder="Informe a categoria">
      </div>

      <div class="uk-margin">
        <p class="title_form">Descrição:</p>
        <input class="uk-input" type="text" name="descricao" 
               value="<?= isset($noticia) ? $noticia->descricao : '' ?>" 
               placeholder="Informe a descrição">
      </div>

      <div class="uk-margin">
        <p class="title_form">Língua:</p>
        <select class="uk-select" name="lingua">
          <option value="0" 
            <?= (isset($noticia) && $noticia->lingua == "0") ? 'selected' : '' ?>>
            Português
          </option>
          <option value="1" 
            <?= (isset($noticia) && $noticia->lingua == "1") ? 'selected' : '' ?>>
            Espanhol
          </option>
        </select>
      </div>

      <div class="uk-margin">
        <p class="title_form">Publicado:</p>
        <?php $oldPub = isset($noticia) ? $noticia->publicado : 0; ?>
        <select class="uk-select" name="publicado">
          <option value="0" <?= $oldPub == 0 ? 'selected' : '' ?>>Desativado</option>
          <option value="1" <?= $oldPub == 1 ? 'selected' : '' ?>>Ativado</option>
        </select>
      </div>
      
      <!-- Conteúdo -->
      <div class="uk-margin">
        <p class="title_form">Conteúdo:</p>
        <textarea id="editor" class="uk-textarea" name="conteudo" rows="8" 
                  placeholder="Informe o conteúdo da notícia">
          <?= isset($noticia) ? $noticia->conteudo : '' ?>
        </textarea>
      </div>

      <!-- Seção de Imagens: Banner e Thumb -->
      <div class="uk-grid-small" uk-grid>
        <!-- Banner -->
        <div class="uk-width-1-2@s" id="coluna-banner-atual" 
          <?= (isset($noticia) && $noticia && !empty($noticia->banner)) ? '' : 'style="display:none;"' ?>>
          <p class="title_form">Banner Atual:</p>
          <img id="imagem-banner-atual" 
               src="<?= $this->base_path() ?>uploads/<?= $noticia->banner ?? '' ?>" 
               alt="Banner Atual" width="200">
        </div>

        <div class="uk-width-1-2@s" id="coluna-banner-nova">
          <p class="title_form">Novo Banner:</p>
          <div uk-form-custom>
            <input type="file" name="banner" accept="image/*" id="file-chooser_banner">
            <button class="uk-button uk-button-default" type="button" tabindex="-1">
              Selecionar Banner
            </button>
          </div>
          <div class="uk-margin">
            <img id="preview-img_banner" class="uk-display-block uk-responsive-width" 
                 width="200" style="display:none;">
          </div>
          <?php if ($imagemBannerError): ?>
            <div class="uk-margin-top"><?= $imagemBannerError ?></div>
          <?php endif; ?>
        </div>
      </div>
      
      <div class="uk-grid-small" uk-grid>
        <!-- Thumb -->
        <div class="uk-width-1-2@s" id="coluna-thumb-atual" 
          <?= (isset($noticia) && $noticia && !empty($noticia->thumb)) ? '' : 'style="display:none;"' ?>>
          <p class="title_form">Thumb Atual:</p>
          <img id="imagem-thumb-atual" 
               src="<?= $this->base_path() ?>uploads/<?= $noticia->thumb ?? '' ?>" 
               alt="Thumb Atual" width="200">
        </div>

        <div class="uk-width-1-2@s" id="coluna-thumb-nova">
          <p class="title_form">Nova Thumb:</p>
          <div uk-form-custom>
            <input type="file" name="thumb" accept="image/*" id="file-chooser_thumb">
            <button class="uk-button uk-button-default" type="button" tabindex="-1">
              Selecionar Thumb
            </button>
          </div>
          <div class="uk-margin">
            <img id="preview-img_thumb" class="uk-display-block uk-responsive-width" 
                 width="200" style="display:none;">
          </div>
          <?php if ($imagemThumbError): ?>
            <div class="uk-margin-top"><?= $imagemThumbError ?></div>
          <?php endif; ?>
        </div>
      </div>
      
      <!-- Botões -->
      <div class="uk-grid">
        <div class="uk-margin">
          <button type="submit" class="uk-button salvar-f" id="salvar">Salvar</button>
        </div>
        <div>
          <a href="<?= $this->path_for('adm_noticias') ?>" 
             class="uk-button voltar-f uk-margin-medium-bottom">
            Voltar
          </a>
        </div>
      </div>
    </fieldset>
  </form>
</section>
<?= $this->end() ?>

<!-- Javascript Footer -->
<?= $this->start('javascript_footer') ?>
<script>
  // Configurando CKEditor para o campo "conteudo"
  CKEDITOR.replace('editor');

  // Banner
  let previewBanner = document.getElementById("preview-img_banner");
  let fileChooserBanner = document.getElementById("file-chooser_banner");
  let currentBanner = document.getElementById("imagem-banner-atual") 
                     ? document.getElementById("imagem-banner-atual").src 
                     : "";

  fileChooserBanner.onchange = function() {
    let reader = new FileReader();
    reader.onload = function(e) {
      previewBanner.src = e.target.result;
      previewBanner.style.display = 'block';
      document.getElementById("coluna-banner-nova").style.display = 'block';
    };
    reader.readAsDataURL(this.files[0]);
  };

  // Thumb
  let previewThumb = document.getElementById("preview-img_thumb");
  let fileChooserThumb = document.getElementById("file-chooser_thumb");
  let currentThumb = document.getElementById("imagem-thumb-atual") 
                    ? document.getElementById("imagem-thumb-atual").src 
                    : "";

  fileChooserThumb.onchange = function() {
    let reader = new FileReader();
    reader.onload = function(e) {
      previewThumb.src = e.target.result;
      previewThumb.style.display = 'block';
      document.getElementById("coluna-thumb-nova").style.display = 'block';
    };
    reader.readAsDataURL(this.files[0]);
  };

  // Validação simples (opcional)
  document.getElementById('salvar').addEventListener("click", function(event) {
    let fileInputBanner = document.querySelector('input[name=banner]');
    let fileInputThumb = document.querySelector('input[name=thumb]');
    if (
      fileInputBanner.value === "" 
      && (previewBanner.src === "" || previewBanner.style.display === "none")
      && fileInputThumb.value === "" 
      && (previewThumb.src === "" || previewThumb.style.display === "none")
      && (!currentBanner || currentBanner === "") 
      && (!currentThumb || currentThumb === "")
    ) {
      event.preventDefault();
      alert("Os campos de <b>Banner</b> e <b>Thumb</b> estão vazios!");
    }
  });
</script>
<?= $this->end() ?>
