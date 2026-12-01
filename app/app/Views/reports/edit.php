<?= view('template/header') ?>
<link rel="stylesheet" href="<?= base_url('assets/libs/quill/dist/quill.snow.css') ?>">
<style>
  /* Etiquetas en español para el selector de encabezado de Quill */
  .ql-snow .ql-picker.ql-header .ql-picker-label::before,
  .ql-snow .ql-picker.ql-header .ql-picker-item::before { content: 'Normal'; }
  .ql-snow .ql-picker.ql-header .ql-picker-label[data-value="1"]::before,
  .ql-snow .ql-picker.ql-header .ql-picker-item[data-value="1"]::before { content: 'Título 1'; }
  .ql-snow .ql-picker.ql-header .ql-picker-label[data-value="2"]::before,
  .ql-snow .ql-picker.ql-header .ql-picker-item[data-value="2"]::before { content: 'Título 2'; }
  .ql-snow .ql-picker.ql-header .ql-picker-label[data-value="3"]::before,
  .ql-snow .ql-picker.ql-header .ql-picker-item[data-value="3"]::before { content: 'Título 3'; }
  .report-quill-wrapper { height: auto; overflow: visible; }
  .report-quill-wrapper .ql-container { height: auto !important; }
  .report-quill-wrapper .ql-editor { min-height: 360px; font-size: 0.96rem; line-height: 1.6; }
  @media (max-width: 767.98px) {
    #aiAssistBar {
      width: 100%;
      display: grid !important;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 0.5rem;
    }
    #aiAssistBar .btn {
      width: 100%;
      padding-left: 0.4rem;
      padding-right: 0.4rem;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    #aiAssistBar .btn:last-child:nth-child(odd) {
      grid-column: 1 / -1;
    }
  }
</style>

<div class="card mb-4">
  <div class="card-header bg-primary-subtle d-flex flex-wrap justify-content-between align-items-center gap-2">
    <h5 class="mb-0 text-primary fw-semibold">Datos del estudio</h5>
    <div class="d-flex flex-wrap gap-2">
      <a href="<?= ohif_url($studyUid) ?>" target="_blank" class="btn btn-sm btn-primary">
        <i class="ti ti-eye me-1"></i> Ver DICOM
      </a>
      <a href="<?= base_url('studies/case/' . urlencode($studyUid)) ?>" class="btn btn-sm btn-outline-primary">
        <i class="ti ti-paperclip me-1"></i> Ficha del Caso
      </a>
      <a href="<?= base_url('reports') ?>" class="btn btn-sm btn-outline-primary">
        <i class="ti ti-arrow-left me-1"></i> Volver
      </a>
    </div>
  </div>
  <?php
    $modality = $study['modality'] ?? extract_study_modality($study ?? []);
    $priority = $study['priority'] ?? 'normal';
    $summaryBox = static function (string $icon, string $label, string $value): string {
        return '<div class="p-3 rounded-2 border border-primary-subtle h-100">'
            . '<span class="text-primary text-uppercase fw-semibold d-flex align-items-center gap-1 mb-1" style="font-size: 0.7rem; letter-spacing: 0.05em;">'
            . '<i class="ti ti-' . esc($icon, 'attr') . '"></i> ' . esc($label) . '</span>'
            . '<span class="fw-semibold text-body fs-3 text-uppercase text-truncate d-block" title="' . esc($value, 'attr') . '">' . esc($value) . '</span>'
            . '</div>';
    };
    $sectionLabelStyle = 'font-size: 0.7rem; letter-spacing: 0.05em;';
  ?>
  <div class="card-body">
    <div class="row g-3">
      <!-- Paciente -->
      <div class="col-12 col-lg-5">
        <div class="text-muted text-uppercase fw-semibold mb-2" style="<?= $sectionLabelStyle ?>">Paciente</div>
        <div class="row g-3">
          <div class="col-12"><?= $summaryBox('user', 'Paciente', format_patient_name($study['patient_name'] ?? null)) ?></div>
          <div class="col-6"><?= $summaryBox('id', 'ID Paciente', (string) ($study['patient_id'] ?? '-')) ?></div>
          <div class="col-6"><?= $summaryBox('cake', 'Edad', (string) ($study['patient_age'] ?? '-')) ?></div>
        </div>
      </div>

      <!-- Estudio -->
      <div class="col-12 col-lg-7">
        <div class="text-muted text-uppercase fw-semibold mb-2" style="<?= $sectionLabelStyle ?>">Estudio</div>
        <div class="row g-3">
          <div class="col-6"><?= $summaryBox('hash', 'Nº Caso', (string) ($study['study_number'] ?? '-')) ?></div>
          <div class="col-6"><?= $summaryBox('calendar', 'Fecha', format_date($study['study_date'] ?? null)) ?></div>
          <div class="col-12"><?= $summaryBox('building-hospital', 'Centro', (string) ($study['center_name'] ?? '-')) ?></div>
        </div>
      </div>

      <!-- Descripción y prioridad -->
      <div class="col-12">
        <div class="row g-3">
          <div class="col-12 col-md-8 col-lg-9">
            <?= $summaryBox('file-description', 'Descripción', trim($modality . ' ' . format_study_description($study['study_description'] ?? null))) ?>
          </div>
          <div class="col-12 col-md-4 col-lg-3">
            <div class="p-3 rounded-2 border border-primary-subtle h-100">
              <span class="text-primary text-uppercase fw-semibold d-flex align-items-center gap-1 mb-1" style="<?= $sectionLabelStyle ?>">
                <i class="ti ti-flag"></i> Prioridad
              </span>
              <div>
                <?php if ($priority === 'urgent'): ?>
                  <span class="badge bg-danger-subtle text-danger border border-danger-subtle fs-2 fw-semibold text-uppercase" style="min-width: 84px;">
                    <i class="ti ti-alert-triangle me-1"></i>Urgente
                  </span>
                <?php else: ?>
                  <span class="badge bg-success-subtle text-success border border-success-subtle fs-2 fw-semibold text-uppercase" style="min-width: 84px;">Normal</span>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <?php if (! empty($study['clinical_notes'])): ?>
      <hr class="my-3">
      <div>
        <span class="text-muted small fw-semibold d-block mb-1"><i class="ti ti-notes me-1"></i> Motivo de consulta del paciente:</span>
        <p class="mb-0 text-body small"><?= nl2br(esc($study['clinical_notes'])) ?></p>
      </div>
    <?php endif; ?>
  </div>
</div>

<?= view('studies/_priors_card', [
    'studyUid'     => $studyUid,
    'priorStudies' => $priorStudies ?? [],
]) ?>

<div class="card">
  <div class="card-header bg-primary-subtle d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div class="d-flex flex-wrap align-items-center gap-2">
      <h5 class="mb-0 text-primary fw-semibold">Editor de informe médico</h5>
      <span id="autosaveStatus" class="badge bg-body text-primary border border-primary-subtle fw-semibold py-1 px-2 d-none" style="font-size: 0.7rem;"></span>
    </div>
    <div class="d-flex align-items-center gap-2">
      <span id="voiceStatus" class="small text-muted d-none"></span>
      <button type="button" id="voiceBtn" class="btn btn-sm btn-primary text-nowrap" title="Dictar por voz (Alt+M)">
        <i class="ti ti-microphone me-1"></i> Dictar por Voz
      </button>
    </div>
  </div>
  <div class="card-body">
    <div id="localDraftBanner" class="alert alert-warning d-none py-2 px-3 mb-3" role="alert">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="small d-flex align-items-center gap-2">
          <i class="ti ti-history fs-5"></i>
          <span id="localDraftBannerText">Se encontró un borrador local más reciente sin guardar en este navegador.</span>
        </div>
        <div class="d-flex gap-2">
          <button type="button" class="btn btn-sm btn-warning" id="restoreLocalDraftBtn">
            <i class="ti ti-restore me-1"></i> Restaurar
          </button>
          <button type="button" class="btn btn-sm btn-outline-warning" id="discardLocalDraftBtn">
            Descartar
          </button>
        </div>
      </div>
    </div>
    <form action="<?= base_url('reports/save/' . urlencode($studyUid)) ?>" method="post">
      <?= csrf_field() ?>

      <div class="mb-3">
        <label for="templateSelect" class="form-label fw-semibold">Aplicar plantilla personal (opcional)</label>
        <div class="input-group flex-nowrap">
          <div class="flex-grow-1 min-w-0">
            <select id="templateSelect" class="form-select">
              <option value="">-- Seleccionar plantilla --</option>
              <?php foreach ($templates as $tpl): ?>
                <option
                  value="<?= (int) $tpl['id'] ?>"
                  data-findings="<?= esc($tpl['findings'], 'attr') ?>"
                  data-impression="<?= esc($tpl['impression'], 'attr') ?>">
                  [<?= esc($tpl['modality']) ?>] <?= esc($tpl['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <a href="<?= base_url('templates') ?>" class="btn bg-transparent border text-body d-flex align-items-center justify-content-center" title="Gestionar mis plantillas">
            <i class="ti ti-template fs-5"></i>
          </a>
        </div>
      </div>

      <div class="mb-4 report-quill-wrapper">
        <label class="form-label fw-semibold">Contenido del Informe</label>
        <div class="d-flex flex-wrap justify-content-start gap-2 mb-2" id="aiAssistBar">
          <?php if (! empty($aiEnabled)): ?>
            <button type="button" class="btn btn-sm btn-outline-primary flex-fill flex-md-grow-0 ai-assist-btn" data-ai-action="impression">
              <i class="ti ti-wand me-1"></i> Generar Conclusión
            </button>
            <button type="button" class="btn btn-sm btn-outline-primary flex-fill flex-md-grow-0 ai-assist-btn" data-ai-action="patient_summary">
              <i class="ti ti-message me-1"></i> Resumen Paciente
            </button>
            <button type="button" class="btn btn-sm btn-outline-primary flex-fill flex-md-grow-0 ai-assist-btn" data-ai-action="format">
              <i class="ti ti-list-details me-1"></i> Ordenar Informe
            </button>
          <?php endif; ?>
          <button type="button" class="btn btn-sm btn-outline-primary flex-fill flex-md-grow-0" id="previewReportBtn">
            <i class="ti ti-eye me-1"></i> Vista Previa
          </button>
        </div>
        <div id="report_editor"></div>
        <textarea class="d-none" id="clinical_history" name="clinical_history"><?= esc(old('clinical_history', $report['clinical_history'] ?? ($study['clinical_notes'] ?? ''))) ?></textarea>
        <textarea class="d-none" id="findings" name="findings"><?= esc(old('findings', $report['findings'] ?? '')) ?></textarea>
        <textarea class="d-none" id="impression" name="impression"><?= esc(old('impression', $report['impression'] ?? '')) ?></textarea>
      </div>

      <!-- Imágenes clave (Key Images) para el PDF -->
      <?php $initialKeyImages = $keyImages ?? []; ?>
      <div class="mb-4" id="keyImagesSection">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <label class="form-label fw-semibold mb-0">
            Imágenes clave en PDF (opcional)
            <span class="text-muted fw-normal small ms-1" id="keyImagesCountBadge">(<?= count($initialKeyImages) ?>/3)</span>
          </label>
          <span class="text-muted small d-none" id="keyImagesStatus"></span>
        </div>

        <div id="keyImagesDropzone" class="dropzone-modern-wrapper p-3 rounded border border-2 border-dashed border-secondary-subtle text-center bg-body-tertiary">
          <input type="file" id="keyImagesFileInput" class="visually-hidden" accept="image/png,image/jpeg,image/webp" multiple>
          <div class="row g-2 text-start<?= empty($initialKeyImages) ? ' d-none' : ' mb-3' ?>" id="keyImagesGrid"></div>
          <h6 class="fw-semibold mb-2">Pega o sube tus imágenes clave</h6>
          <button type="button" class="btn btn-sm btn-outline-primary px-3" id="keyImagesPickBtn" <?= count($initialKeyImages) >= 3 ? 'disabled' : '' ?>>
            <i class="ti ti-photo-plus me-1"></i> Añadir imagen
          </button>
        </div>
      </div>

      <?php if (empty($canSignReport)): ?>
        <div class="alert alert-info py-2 px-3 small mb-3 d-flex align-items-center gap-2">
          <i class="ti ti-shield-lock fs-5"></i>
          <div>
            <strong>Borrador:</strong>
            <?php if (! empty($assignedDoctor)): ?>
              Solo el médico asignado (<strong><?= esc($assignedDoctor->full_name ?: $assignedDoctor->username) ?></strong>) puede firmar y publicar este informe.
            <?php else: ?>
              Solo un usuario con rol Médico puede firmar y publicar este informe.
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>

      <div class="d-flex flex-wrap justify-content-center gap-2 position-relative" style="z-index: 5;">
        <a href="<?= base_url('reports') ?>" class="btn btn-sm btn-dark">Cancelar</a>
        <button type="submit" name="action_type" value="draft" class="btn btn-sm btn-primary">
          <i class="ti ti-device-floppy me-1"></i> Guardar Borrador
        </button>
        <?php if (! empty($canSignReport)): ?>
          <button type="submit" name="action_type" value="publish" class="btn btn-sm btn-success">
            <i class="ti ti-check me-1"></i> Firmar y Publicar Informe
          </button>
        <?php endif; ?>
        <?php
          $currentUser     = auth()->user();
          $canDeleteReport = user_can_delete_report($currentUser, $report ?? null, $study ?? null);
        ?>
        <?php if ($canDeleteReport): ?>
          <button type="button" id="deleteReportBtn" class="btn btn-sm btn-danger">
            <i class="ti ti-trash me-1"></i> Eliminar Informe
          </button>
        <?php endif; ?>
      </div>
    </form>

    <?php if (! empty($canDeleteReport)): ?>
      <form id="deleteReportForm" action="<?= base_url('reports/delete/' . urlencode($studyUid)) ?>" method="post" class="d-none">
        <?= csrf_field() ?>
      </form>
    <?php endif; ?>
  </div>
</div>

<?php if (! empty($aiEnabled)): ?>
  <div class="modal fade" id="aiPreviewModal" tabindex="-1" aria-labelledby="aiPreviewModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
      <div class="modal-content">
        <div class="modal-header bg-primary-subtle">
          <h5 class="modal-title text-primary fw-semibold" id="aiPreviewModalTitle">
            <i class="ti ti-robot me-1"></i> Sugerencia del Asistente IA
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">
          <p class="text-muted small mb-2" id="aiPreviewHint">Revisa y ajusta el texto antes de aplicarlo al informe.</p>
          <div class="border rounded-2 p-3 ql-editor bg-body" id="aiPreviewEditor" contenteditable="true" style="min-height: 220px; max-height: 55vh; overflow-y: auto; font-size: 0.96rem; line-height: 1.6;"></div>
        </div>
        <div class="modal-footer flex-wrap gap-2">
          <button type="button" class="btn btn-sm btn-dark" data-bs-dismiss="modal">Cerrar</button>
          <button type="button" class="btn btn-sm btn-outline-primary" id="aiCopyBtn">
            <i class="ti ti-copy me-1"></i> Copiar
          </button>
          <button type="button" class="btn btn-sm btn-primary" id="aiApplyBtn">
            <i class="ti ti-check me-1"></i> Aplicar al informe
          </button>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/libs/quill/dist/quill.min.js') ?>" {csp-script-nonce}></script>
<script src="<?= base_url('assets/js/report-editor-voice.js') ?>" {csp-script-nonce}></script>
<script {csp-script-nonce}>
  const deleteReportBtn  = document.getElementById('deleteReportBtn');
  const deleteReportForm = document.getElementById('deleteReportForm');
  if (deleteReportBtn && deleteReportForm) {
    deleteReportBtn.addEventListener('click', function() {
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          icon: 'warning',
          title: '¿Eliminar informe?',
          text: 'El estudio volverá a estado Pendiente.',
          showCancelButton: true,
          confirmButtonText: 'Sí, eliminar',
          cancelButtonText: 'Cancelar',
          customClass: {
            confirmButton: 'btn btn-danger me-2',
            cancelButton: 'btn btn-outline-secondary'
          },
          buttonsStyling: false
        }).then(function(result) {
          if (result.isConfirmed) {
            deleteReportForm.submit();
          }
        });
      } else if (confirm('¿Eliminar este informe?')) {
        deleteReportForm.submit();
      }
    });
  }

  const voiceHelpers = window.ReportVoiceHelpers;
  const quillToolbar = [
    [{ header: [1, 2, 3, false] }],
    ['bold', 'italic', 'underline', 'strike'],
    [{ list: 'ordered' }, { list: 'bullet' }],
    [{ align: [] }],
    ['clean']
  ];

  const toolbarTooltips = {
    '.ql-bold': 'Negrita',
    '.ql-italic': 'Cursiva',
    '.ql-underline': 'Subrayado',
    '.ql-strike': 'Tachado',
    '.ql-list[value="ordered"]': 'Lista numerada',
    '.ql-list[value="bullet"]': 'Lista con viñetas',
    '.ql-clean': 'Limpiar formato',
    '.ql-header .ql-picker-label': 'Estilo de texto',
    '.ql-align .ql-picker-label': 'Alineación',
  };

  function toHtmlBlock(raw) {
    const val = (raw || '').trim();
    if (!val) return '<p><br></p>';
    if (/<[a-z][\s\S]*>/i.test(val)) return val;
    return val
      .split(/\n+/)
      .map(function(line) {
        const div = document.createElement('div');
        div.textContent = line;
        return '<p>' + div.innerHTML + '</p>';
      })
      .join('');
  }

  function composeUnifiedHtml(clinical, findings, impression) {
    const parts = [];
    if ((clinical || '').trim() !== '') {
      parts.push('<h3>Antecedentes / Motivo Clínico</h3>' + toHtmlBlock(clinical));
    }
    parts.push(toHtmlBlock(findings));
    if ((impression || '').trim() !== '') {
      parts.push(toHtmlBlock(impression));
    }
    return parts.join('<p><br></p>');
  }

  function splitUnifiedHtml(html) {
    const container = document.createElement('div');
    container.innerHTML = html || '';

    const sections = { clinical_history: [], findings: [], impression: [] };
    let current = null;
    let foundAnyHeading = false;

    Array.from(container.childNodes).forEach(function(node) {
      const isHeadingTag = node.nodeType === Node.ELEMENT_NODE && /^H[1-4]$/.test(node.tagName);
      const isBoldSectionLabel = node.nodeType === Node.ELEMENT_NODE
        && node.tagName === 'P'
        && (node.textContent || '').trim().length <= 60
        && node.querySelector('strong, b') !== null
        && (node.querySelector('strong, b').textContent || '').trim() === (node.textContent || '').trim();

      if (isHeadingTag || isBoldSectionLabel) {
        const headingText = (node.textContent || '')
          .toLowerCase()
          .normalize('NFD')
          .replace(/[\u0300-\u036f]/g, '');
        if (headingText.includes('antecedente') || headingText.includes('motivo') || headingText.includes('historia')) {
          current = 'clinical_history';
          foundAnyHeading = true;
          return;
        }
        if (headingText.includes('hallazgo')) {
          current = 'findings';
          foundAnyHeading = true;
          return;
        }
        if (headingText.includes('conclusion') || headingText.includes('impresion')) {
          current = 'impression';
          foundAnyHeading = true;
          return;
        }
      }

      if (current) {
        sections[current].push(node.outerHTML || node.textContent || '');
      } else {
        sections.findings.push(node.outerHTML || node.textContent || '');
      }
    });

    const cleanBlock = function(arr) {
      const joined = arr.join('').trim();
      const tmp = document.createElement('div');
      tmp.innerHTML = joined;
      return tmp.textContent.trim() === '' ? '' : joined;
    };

    if (!foundAnyHeading) {
      return {
        clinical_history: '',
        findings: cleanBlock(sections.findings),
        impression: '',
      };
    }

    return {
      clinical_history: cleanBlock(sections.clinical_history),
      findings: cleanBlock(sections.findings),
      impression: cleanBlock(sections.impression),
    };
  }

  const clinicalTa   = document.getElementById('clinical_history');
  const findingsTa   = document.getElementById('findings');
  const impressionTa = document.getElementById('impression');
  const editorEl     = document.getElementById('report_editor');
  const autosaveStatusEl = document.getElementById('autosaveStatus');
  const localDraftBanner = document.getElementById('localDraftBanner');
  const localDraftBannerText = document.getElementById('localDraftBannerText');
  const restoreLocalDraftBtn = document.getElementById('restoreLocalDraftBtn');
  const discardLocalDraftBtn = document.getElementById('discardLocalDraftBtn');
  const draftStorageKey = <?= json_encode('pacsline_report_draft_' . (int) auth()->id() . '_' . $studyUid) ?>;
  let reportQuill     = null;
  let initialSnapshot = '';
  let isDirty         = false;
  let isSubmitting    = false;
  let autosaveTimer   = null;

  function clearLocalDraft() {
    try {
      localStorage.removeItem(draftStorageKey);
    } catch (e) {}
  }

  function setAutosaveBadge(text) {
    if (!autosaveStatusEl) return;
    if (!text) {
      autosaveStatusEl.textContent = '';
      autosaveStatusEl.classList.add('d-none');
      return;
    }
    autosaveStatusEl.textContent = text;
    autosaveStatusEl.classList.remove('d-none');
  }

  function saveLocalDraftNow() {
    if (!reportQuill || isSubmitting) return;
    const currentHtml = reportQuill.root.innerHTML;
    if (currentHtml === initialSnapshot) {
      isDirty = false;
      clearLocalDraft();
      setAutosaveBadge('');
      return;
    }
    isDirty = true;
    try {
      localStorage.setItem(draftStorageKey, JSON.stringify({
        html: currentHtml,
        savedAt: Date.now(),
      }));
      const now = new Date();
      const hh  = String(now.getHours()).padStart(2, '0');
      const mm  = String(now.getMinutes()).padStart(2, '0');
      setAutosaveBadge('Borrador local ' + hh + ':' + mm);
    } catch (e) {
      setAutosaveBadge('Cambios sin guardar');
    }
  }

  function scheduleLocalAutosave() {
    if (!reportQuill || isSubmitting) return;
    isDirty = reportQuill.root.innerHTML !== initialSnapshot;
    if (!isDirty) {
      clearTimeout(autosaveTimer);
      clearLocalDraft();
      setAutosaveBadge('');
      return;
    }
    setAutosaveBadge('Cambios sin guardar…');
    clearTimeout(autosaveTimer);
    autosaveTimer = setTimeout(saveLocalDraftNow, 1200);
  }

  function syncUnifiedToTextareas() {
    if (!reportQuill) return;
    const split = splitUnifiedHtml(reportQuill.root.innerHTML);
    if (clinicalTa) clinicalTa.value = split.clinical_history;
    if (findingsTa) findingsTa.value = split.findings;
    if (impressionTa) impressionTa.value = split.impression;
  }

  if (editorEl && typeof Quill !== 'undefined') {
    reportQuill = new Quill(editorEl, {
      theme: 'snow',
      placeholder: 'Redacta el informe médico aquí…',
      modules: { toolbar: quillToolbar },
    });

    // Evitar que Quill pegue imágenes gigantes dentro del texto; las capturas van a "Imágenes clave en PDF".
    const clipboardModule = reportQuill.getModule('clipboard');
    if (clipboardModule && typeof clipboardModule.addMatcher === 'function') {
      const Delta = Quill.import('delta');
      clipboardModule.addMatcher('IMG', function() {
        return new Delta();
      });
    }

    const toolbarModule = reportQuill.getModule('toolbar');
    if (toolbarModule && toolbarModule.container) {
      Object.keys(toolbarTooltips).forEach(function(sel) {
        const btn = toolbarModule.container.querySelector(sel);
        if (btn) btn.setAttribute('title', toolbarTooltips[sel]);
      });
    }

    const initialHtml = composeUnifiedHtml(
      clinicalTa ? clinicalTa.value : '',
      findingsTa ? findingsTa.value : '',
      impressionTa ? impressionTa.value : ''
    );
    reportQuill.clipboard.dangerouslyPasteHTML(initialHtml);
    syncUnifiedToTextareas();
    initialSnapshot = reportQuill.root.innerHTML;

    // Comprobar si existe un borrador local más reciente (< 7 días)
    try {
      const rawSaved = localStorage.getItem(draftStorageKey);
      if (rawSaved) {
        const parsed = JSON.parse(rawSaved);
        const maxAgeMs = 7 * 24 * 60 * 60 * 1000;
        const isFresh = parsed && typeof parsed.html === 'string' && parsed.html.trim() !== ''
          && parsed.html !== initialSnapshot
          && (!parsed.savedAt || (Date.now() - parsed.savedAt) < maxAgeMs);

        if (isFresh && localDraftBanner) {
          if (parsed.savedAt && localDraftBannerText) {
            const d = new Date(parsed.savedAt);
            const label = d.toLocaleDateString('es-ES') + ' ' + d.toLocaleTimeString('es-ES', { hour: '2-digit', minute: '2-digit' });
            localDraftBannerText.textContent = 'Se encontró un borrador local sin guardar (' + label + ').';
          }
          localDraftBanner.classList.remove('d-none');

          if (restoreLocalDraftBtn) {
            restoreLocalDraftBtn.addEventListener('click', function() {
              reportQuill.clipboard.dangerouslyPasteHTML(parsed.html);
              syncUnifiedToTextareas();
              isDirty = reportQuill.root.innerHTML !== initialSnapshot;
              setAutosaveBadge('Borrador local restaurado');
              localDraftBanner.classList.add('d-none');
            });
          }
          if (discardLocalDraftBtn) {
            discardLocalDraftBtn.addEventListener('click', function() {
              clearLocalDraft();
              localDraftBanner.classList.add('d-none');
            });
          }
        } else {
          clearLocalDraft();
        }
      }
    } catch (e) {}

    reportQuill.on('text-change', function() {
      syncUnifiedToTextareas();
      scheduleLocalAutosave();
    });
  }

  window.addEventListener('beforeunload', function(e) {
    if (isDirty && !isSubmitting) {
      e.preventDefault();
      e.returnValue = '';
    }
  });

  if (deleteReportForm) {
    deleteReportForm.addEventListener('submit', function() {
      isSubmitting = true;
      isDirty = false;
      clearLocalDraft();
    });
  }

  // Sincronizar y validar al enviar el formulario
  const reportForm = document.querySelector('form[action*="/reports/save/"]');
  if (reportForm) {
    reportForm.addEventListener('submit', function(e) {
      syncUnifiedToTextareas();
      const totalPlain = reportQuill ? reportQuill.getText().trim() : '';
      if (totalPlain.length < 5) {
        e.preventDefault();
        if (reportQuill) reportQuill.focus();
        if (typeof Swal !== 'undefined') {
          Swal.fire({ icon: 'warning', title: 'Informe incompleto', text: 'El informe debe tener al menos 5 caracteres.' });
        } else {
          alert('El informe debe tener al menos 5 caracteres.');
        }
        return;
      }

      const findingsTmp = document.createElement('div');
      findingsTmp.innerHTML = findingsTa ? findingsTa.value : '';
      const findingsPlain = (findingsTmp.textContent || '').trim();
      if (findingsPlain.length < 5 && findingsTa && reportQuill) {
        // Si el médico escribió fuera de la sección Hallazgos, guardar todo el contenido para no bloquear el envío
        findingsTa.value = reportQuill.root.innerHTML;
      }

      isSubmitting = true;
      isDirty = false;
      clearTimeout(autosaveTimer);
      clearLocalDraft();
    });
  }

  const templateSelect = document.getElementById('templateSelect');
  if (templateSelect) {
    const resetTemplateSelect = function() {
      templateSelect.value = '';
      if (window.jQuery && window.jQuery(templateSelect).data('select2')) {
        window.jQuery(templateSelect).val('').trigger('change.select2');
      }
    };

    const applySelectedTemplate = function(findingsVal, impressionVal) {
      if (!reportQuill) return;
      const current = splitUnifiedHtml(reportQuill.root.innerHTML);
      const newHtml = composeUnifiedHtml(current.clinical_history, findingsVal, impressionVal);
      reportQuill.clipboard.dangerouslyPasteHTML(newHtml);
      syncUnifiedToTextareas();
      scheduleLocalAutosave();
    };

    templateSelect.addEventListener('change', function() {
      const opt = templateSelect.options[templateSelect.selectedIndex];
      if (!opt || !opt.value || !reportQuill) return;
      const findingsVal   = opt.getAttribute('data-findings') || '';
      const impressionVal = opt.getAttribute('data-impression') || '';

      const current = splitUnifiedHtml(reportQuill.root.innerHTML);
      const tmp = document.createElement('div');
      tmp.innerHTML = (current.findings || '') + ' ' + (current.impression || '');
      const hasExistingBody = (tmp.textContent || '').trim().length > 0;

      if (!hasExistingBody) {
        applySelectedTemplate(findingsVal, impressionVal);
        return;
      }

      if (typeof Swal !== 'undefined') {
        Swal.fire({
          icon: 'warning',
          title: '¿Reemplazar contenido actual?',
          text: 'Al aplicar esta plantilla se sobrescribirán los hallazgos y la conclusión actuales (se conservan los antecedentes clínicos).',
          showCancelButton: true,
          confirmButtonText: 'Sí, aplicar plantilla',
          cancelButtonText: 'Cancelar',
          customClass: {
            confirmButton: 'btn btn-primary me-2',
            cancelButton: 'btn btn-dark'
          },
          buttonsStyling: false
        }).then(function(result) {
          if (result.isConfirmed) {
            applySelectedTemplate(findingsVal, impressionVal);
          } else {
            resetTemplateSelect();
          }
        });
      } else if (confirm('¿Reemplazar los hallazgos y la conclusión actuales con esta plantilla?')) {
        applySelectedTemplate(findingsVal, impressionVal);
      } else {
        resetTemplateSelect();
      }
    });
  }

  function jumpToSectionInEditor(sectionKey) {
    if (!reportQuill) return false;
    const text = reportQuill.getText();
    const patterns = {
      clinical_history: /antecedentes\s*\/\s*motivo cl[ií]nico/i,
      findings: /hallazgos/i,
      impression: /conclusi[oó]n(\s*\/\s*impresi[oó]n diagn[oó]stica)?/i,
    };
    const match = text.match(patterns[sectionKey]);
    if (!match || typeof match.index !== 'number') return false;
    const lineEnd = text.indexOf('\n', match.index);
    const targetPos = lineEnd !== -1 ? lineEnd + 1 : text.length;
    reportQuill.setSelection(targetPos, 0, 'user');
    reportQuill.focus();
    return true;
  }

  function insertTextIntoActiveEditor(rawText) {
    if (!reportQuill) return;

    const range = reportQuill.getSelection(true) || { index: Math.max(0, reportQuill.getLength() - 1), length: 0 };
    const before = reportQuill.getText(0, range.index);
    const after = reportQuill.getText(range.index + range.length);

    const startsWithPunctuation = /^[.,:;)\n]/.test(rawText);
    const needsLeadingSpace = before.length > 0 && !/[\s(\n]$/.test(before) && !startsWithPunctuation;
    const needsTrailingSpace = after.length > 1 && !/^[\s.,:;)\n]/.test(after) && !/[\s(\n]$/.test(rawText);

    let formatted = rawText;
    if (before.length === 0 || /([.!?]\s*|\n)$/.test(before)) {
      formatted = formatted.replace(/^[a-záéíóúñ]/, function(ch) {
        return ch.toUpperCase();
      });
    }

    const toInsert = (needsLeadingSpace ? ' ' : '') + formatted + (needsTrailingSpace ? ' ' : '');
    if (range.length > 0) {
      reportQuill.deleteText(range.index, range.length, 'user');
    }
    reportQuill.insertText(range.index, toInsert, 'user');
    reportQuill.setSelection(range.index + toInsert.length, 0, 'user');
    syncUnifiedToTextareas();
  }

  const voiceBtn = document.getElementById('voiceBtn');
  const voiceStatus = document.getElementById('voiceStatus');
  const transcribeUrl = <?= json_encode(base_url('reports/transcribe')) ?>;
  const csrfTokenName = <?= json_encode(csrf_token()) ?>;
  let csrfTokenHash = <?= json_encode(csrf_hash()) ?>;

  function setVoiceStatus(message, isError) {
    if (!voiceStatus) return;
    if (!message) {
      voiceStatus.textContent = '';
      voiceStatus.classList.add('d-none');
      voiceStatus.classList.remove('text-danger', 'text-muted');
      return;
    }
    voiceStatus.textContent = message;
    voiceStatus.classList.remove('d-none', 'text-danger', 'text-muted');
    voiceStatus.classList.add(isError ? 'text-danger' : 'text-muted');
  }

  const supportsMediaRecorder =
    typeof window.MediaRecorder !== 'undefined' &&
    navigator.mediaDevices &&
    typeof navigator.mediaDevices.getUserMedia === 'function';

  if (!window.isSecureContext) {
    voiceBtn.disabled = true;
    voiceBtn.title = 'El dictado por voz requiere HTTPS o localhost.';
    setVoiceStatus('El dictado por voz requiere conexión segura (HTTPS).', true);
  } else if (!supportsMediaRecorder) {
    voiceBtn.disabled = true;
    voiceBtn.title = 'Tu navegador no soporta grabación de audio.';
    setVoiceStatus('Grabación de audio no disponible en este navegador.', true);
  } else {
    let mediaRecorder = null;
    let mediaStream = null;
    let audioCtx = null;
    let analyser = null;
    let vadInterval = null;
    let timerInterval = null;
    let recording = false;
    let startedAt = 0;
    let chunkStartedAt = 0;
    let lastSpeechAt = 0;
    let hasSpokenInChunk = false;
    let rotatingChunk = false;
    let uploadQueue = [];
    let isUploading = false;
    let selectedMime = '';

    const SPEECH_RMS_THRESHOLD = 0.015;
    const SILENCE_MS = 850;
    const MIN_CHUNK_MS = 1100;
    const MAX_CHUNK_MS = 10000;

    function pickMimeType() {
      const candidates = ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4', 'audio/ogg;codecs=opus'];
      for (let i = 0; i < candidates.length; i++) {
        if (MediaRecorder.isTypeSupported(candidates[i])) {
          return candidates[i];
        }
      }
      return '';
    }

    function cleanupAudioCapture() {
      if (vadInterval) {
        clearInterval(vadInterval);
        vadInterval = null;
      }
      if (timerInterval) {
        clearInterval(timerInterval);
        timerInterval = null;
      }
      if (audioCtx) {
        audioCtx.close().catch(function() {});
        audioCtx = null;
        analyser = null;
      }
      if (mediaStream) {
        mediaStream.getTracks().forEach(function(t) { t.stop(); });
        mediaStream = null;
      }
    }

    function setIdleButton() {
      voiceBtn.disabled = false;
      voiceBtn.classList.remove('btn-danger');
      voiceBtn.classList.add('btn-primary');
      voiceBtn.innerHTML = '<i class="ti ti-microphone me-1"></i> Dictar por Voz';
    }

    function setRecordingButton() {
      voiceBtn.disabled = false;
      voiceBtn.classList.remove('btn-primary');
      voiceBtn.classList.add('btn-danger');
      voiceBtn.innerHTML = '<i class="ti ti-player-stop me-1"></i> Detener Dictado';
    }

    function setTranscribingButton() {
      voiceBtn.disabled = true;
      voiceBtn.classList.remove('btn-danger');
      voiceBtn.classList.add('btn-primary');
      voiceBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Transcribiendo…';
    }

    function updateRecordingStatus() {
      if (!recording) return;
      const secs = Math.floor((Date.now() - startedAt) / 1000);
      const mm = Math.floor(secs / 60);
      const ss = String(secs % 60).padStart(2, '0');
      const suffix = isUploading ? ' · Transcribiendo…' : '';
      setVoiceStatus('Grabando (' + mm + ':' + ss + ')' + suffix, false);
    }

    async function transcribeChunk(blob, mimeType) {
      const ext = mimeType.indexOf('mp4') !== -1 ? 'm4a' : (mimeType.indexOf('ogg') !== -1 ? 'ogg' : 'webm');
      const formData = new FormData();
      formData.append('audio', blob, 'dictado.' + ext);
      formData.append(csrfTokenName, csrfTokenHash);

      const resp = await fetch(transcribeUrl, {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
      });
      const data = await resp.json().catch(function() { return {}; });
      if (data && data.csrf_hash) {
        csrfTokenHash = data.csrf_hash;
        const hiddenCsrf = document.querySelector('input[name="' + csrfTokenName + '"]');
        if (hiddenCsrf) hiddenCsrf.value = data.csrf_hash;
      }

      if (!resp.ok) {
        throw new Error((data && data.error) || 'Error al transcribir.');
      }

      const rawText = (data && data.text ? data.text : '').trim();
      if (!rawText) return;

      const navTarget = voiceHelpers ? voiceHelpers.detectNavigationCommand(rawText) : null;
      if (navTarget && jumpToSectionInEditor(navTarget)) {
        return;
      }

      const processed = voiceHelpers
        ? voiceHelpers.applyVoiceCommands(rawText, voiceHelpers.VOICE_MACROS)
        : rawText;

      if (processed) {
        insertTextIntoActiveEditor(processed);
      }
    }

    async function processUploadQueue() {
      if (isUploading) return;
      isUploading = true;
      updateRecordingStatus();

      try {
        while (uploadQueue.length > 0) {
          const item = uploadQueue.shift();
          try {
            await transcribeChunk(item.blob, item.mimeType);
          } catch (err) {
            setVoiceStatus(err.message || 'Error al transcribir.', true);
          }
        }
      } finally {
        isUploading = false;
        if (recording) {
          updateRecordingStatus();
        } else {
          setIdleButton();
          if (voiceStatus && !voiceStatus.classList.contains('text-danger')) {
            setVoiceStatus('Dictado completado.', false);
          }
        }
      }
    }

    function startNewRecorderChunk() {
      if (!recording || !mediaStream) return;
      const chunks = [];
      const spokenFlagSnapshot = { active: false };
      chunkStartedAt = Date.now();
      lastSpeechAt = chunkStartedAt;
      hasSpokenInChunk = false;

      let rec;
      try {
        rec = selectedMime ? new MediaRecorder(mediaStream, { mimeType: selectedMime }) : new MediaRecorder(mediaStream);
      } catch (err) {
        recording = false;
        cleanupAudioCapture();
        setIdleButton();
        setVoiceStatus('No se pudo iniciar la grabación.', true);
        return;
      }

      rec.ondataavailable = function(e) {
        if (e.data && e.data.size > 0) {
          chunks.push(e.data);
        }
        if (hasSpokenInChunk) {
          spokenFlagSnapshot.active = true;
        }
      };

      rec.onstop = function() {
        const finalMime = rec.mimeType || selectedMime || 'audio/webm';
        const blob = new Blob(chunks, { type: finalMime });
        const shouldSend = blob.size > 0 && (spokenFlagSnapshot.active || hasSpokenInChunk);

        if (recording && rotatingChunk) {
          rotatingChunk = false;
          startNewRecorderChunk();
        }

        if (shouldSend) {
          uploadQueue.push({ blob: blob, mimeType: finalMime });
          processUploadQueue();
        } else if (!recording && !isUploading && uploadQueue.length === 0) {
          setIdleButton();
          setVoiceStatus('Dictado detenido.', false);
        }
      };

      mediaRecorder = rec;
      rec.start();
    }

    async function toggleDictation() {
      if (recording) {
        recording = false;
        rotatingChunk = false;
        cleanupAudioCapture();
        if (isUploading || uploadQueue.length > 0) {
          setTranscribingButton();
          setVoiceStatus('Transcribiendo tramo final…', false);
        } else {
          setTranscribingButton();
        }
        if (mediaRecorder && mediaRecorder.state !== 'inactive') {
          mediaRecorder.stop();
        } else if (!isUploading && uploadQueue.length === 0) {
          setIdleButton();
          setVoiceStatus('Dictado detenido.', false);
        }
        return;
      }

      try {
        mediaStream = await navigator.mediaDevices.getUserMedia({ audio: true });
      } catch (err) {
        setVoiceStatus('Permiso de micrófono denegado o no disponible.', true);
        return;
      }

      selectedMime = pickMimeType();
      recording = true;
      startedAt = Date.now();
      setRecordingButton();

      // Detector de pausas (VAD) con AudioContext para enviar frase a frase
      const AudioContextCtor = window.AudioContext || window.webkitAudioContext;
      if (AudioContextCtor) {
        try {
          audioCtx = new AudioContextCtor();
          if (audioCtx.state === 'suspended') {
            await audioCtx.resume();
          }
          const source = audioCtx.createMediaStreamSource(mediaStream);
          analyser = audioCtx.createAnalyser();
          analyser.fftSize = 1024;
          source.connect(analyser);
          const pcm = new Float32Array(analyser.fftSize);

          vadInterval = setInterval(function() {
            if (!recording || !analyser || rotatingChunk) return;
            analyser.getFloatTimeDomainData(pcm);
            let sum = 0;
            for (let i = 0; i < pcm.length; i++) {
              sum += pcm[i] * pcm[i];
            }
            const rms = Math.sqrt(sum / pcm.length);
            const now = Date.now();

            if (rms >= SPEECH_RMS_THRESHOLD) {
              hasSpokenInChunk = true;
              lastSpeechAt = now;
            }

            const elapsed = now - chunkStartedAt;
            const silenceDuration = now - lastSpeechAt;
            const shouldRotateByPause = hasSpokenInChunk && elapsed >= MIN_CHUNK_MS && silenceDuration >= SILENCE_MS;
            const shouldRotateByMax = hasSpokenInChunk && elapsed >= MAX_CHUNK_MS;

            if ((shouldRotateByPause || shouldRotateByMax) && mediaRecorder && mediaRecorder.state === 'recording') {
              rotatingChunk = true;
              mediaRecorder.stop();
            }
          }, 80);
        } catch (err) {
          // Si AudioContext falla, sigue funcionando en modo manual al pulsar Detener
          hasSpokenInChunk = true;
        }
      } else {
        hasSpokenInChunk = true;
      }

      startNewRecorderChunk();
      updateRecordingStatus();
      timerInterval = setInterval(updateRecordingStatus, 500);
    }

    voiceBtn.addEventListener('click', toggleDictation);

    document.addEventListener('keydown', function(e) {
      if (e.altKey && !e.ctrlKey && !e.metaKey && e.key.toLowerCase() === 'm') {
        e.preventDefault();
        if (!voiceBtn.disabled) toggleDictation();
      }
    });
  }

  <?php if (! empty($aiEnabled)): ?>
  (function() {
    const aiUrl      = <?= json_encode(base_url('reports/ai-assist')) ?>;
    const aiModality = <?= json_encode((string) ($modality ?? '')) ?>;
    const aiDesc     = <?= json_encode((string) ($study['study_description'] ?? '')) ?>;
    const aiButtons  = document.querySelectorAll('.ai-assist-btn');
    const modalEl    = document.getElementById('aiPreviewModal');
    const titleEl    = document.getElementById('aiPreviewModalTitle');
    const hintEl     = document.getElementById('aiPreviewHint');
    const previewEl  = document.getElementById('aiPreviewEditor');
    const applyBtn   = document.getElementById('aiApplyBtn');
    const copyBtn    = document.getElementById('aiCopyBtn');
    let currentAction = '';
    let aiModal = null;

    function escapeAiHtml(str) {
      return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    }

    function inlineMarkdownToHtml(text) {
      return escapeAiHtml(text)
        .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
        .replace(/__(.+?)__/g, '<strong>$1</strong>')
        .replace(/(^|[^*])\*([^*]+)\*(?!\*)/g, '$1<em>$2</em>');
    }

    function markdownToEditorHtml(raw) {
      const lines = String(raw || '').replace(/\r\n/g, '\n').split('\n');
      const out = [];
      let listType = null;

      function closeList() {
        if (listType) {
          out.push('</' + listType + '>');
          listType = null;
        }
      }

      lines.forEach(function(rawLine) {
        const line = rawLine.trim();
        if (!line) {
          closeList();
          return;
        }

        const ulMatch = line.match(/^[-*•]\s+(.+)$/);
        if (ulMatch) {
          if (listType !== 'ul') {
            closeList();
            listType = 'ul';
            out.push('<ul>');
          }
          out.push('<li>' + inlineMarkdownToHtml(ulMatch[1]) + '</li>');
          return;
        }

        const olMatch = line.match(/^\d+[.)]\s+(.+)$/);
        if (olMatch) {
          if (listType !== 'ol') {
            closeList();
            listType = 'ol';
            out.push('<ol>');
          }
          out.push('<li>' + inlineMarkdownToHtml(olMatch[1]) + '</li>');
          return;
        }

        closeList();
        const headingMatch = line.match(/^#{1,4}\s+(.+)$/);
        if (headingMatch) {
          out.push('<p><strong>' + inlineMarkdownToHtml(headingMatch[1]) + '</strong></p>');
        } else {
          out.push('<p>' + inlineMarkdownToHtml(line) + '</p>');
        }
      });

      closeList();
      return out.join('') || '<p><br></p>';
    }

    const actionMeta = {
      impression: {
        title: 'Conclusión / Impresión Diagnóstica sugerida',
        hint: 'Se actualizará la sección de Conclusión / Impresión Diagnóstica manteniendo tus hallazgos.',
        applyLabel: 'Aplicar a Conclusión',
      },
      format: {
        title: 'Informe ordenado y maquetado',
        hint: 'Revisa los subtítulos en negrita y saltos de línea antes de aplicarlo al informe.',
        applyLabel: 'Aplicar al informe',
      },
      patient_summary: {
        title: 'Resumen en lenguaje sencillo para el paciente',
        hint: 'Puedes copiarlo para entregárselo al paciente o insertarlo al final del informe.',
        applyLabel: 'Insertar al final del informe',
      },
    };

    function syncCsrfInputs(newHash) {
      if (!newHash) return;
      csrfTokenHash = newHash;
      document.querySelectorAll('input[name="' + csrfTokenName + '"]').forEach(function(inp) {
        inp.value = newHash;
      });
    }

    function setButtonsBusy(activeBtn, busy) {
      aiButtons.forEach(function(btn) {
        btn.disabled = busy;
        if (btn === activeBtn) {
          if (busy) {
            btn.dataset.origHtml = btn.innerHTML;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Procesando...';
          } else if (btn.dataset.origHtml) {
            btn.innerHTML = btn.dataset.origHtml;
          }
        }
      });
    }

    aiButtons.forEach(function(btn) {
      btn.addEventListener('click', async function() {
        const action = btn.getAttribute('data-ai-action') || '';
        if (!action || !reportQuill) return;

        syncUnifiedToTextareas();
        const sections = splitUnifiedHtml(reportQuill.root.innerHTML);
        const tmp = document.createElement('div');
        if (action === 'patient_summary' && sections.impression) {
          tmp.innerHTML = (sections.findings || '') + '\n' + sections.impression;
        } else {
          tmp.innerHTML = sections.findings || reportQuill.root.innerHTML;
        }
        const findingsPlain = (tmp.textContent || '').trim();

        if (findingsPlain.length < 10) {
          if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'warning', title: 'Faltan hallazgos', text: 'Escribe primero los hallazgos del estudio para usar el asistente.' });
          } else {
            alert('Escribe primero los hallazgos del estudio.');
          }
          return;
        }

        setButtonsBusy(btn, true);
        try {
          const body = new URLSearchParams();
          body.set(csrfTokenName, csrfTokenHash);
          body.set('action', action);
          body.set('modality', aiModality);
          body.set('study_description', aiDesc);
          body.set('clinical_history', clinicalTa ? clinicalTa.value : '');
          body.set('findings', findingsPlain);

          const resp = await fetch(aiUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: body.toString(),
          });
          const data = await resp.json().catch(function() { return {}; });
          if (data.csrf_hash) syncCsrfInputs(data.csrf_hash);

          if (!resp.ok || !data.text) {
            const msg = data.error || 'No se pudo obtener respuesta de la IA.';
            if (typeof Swal !== 'undefined') {
              Swal.fire({ icon: 'error', title: 'Error del asistente IA', text: msg });
            } else {
              alert(msg);
            }
            return;
          }

          currentAction = action;
          const meta = actionMeta[action] || actionMeta.impression;
          if (titleEl) titleEl.innerHTML = '<i class="ti ti-robot me-1"></i> ' + meta.title;
          if (hintEl) hintEl.textContent = meta.hint;
          if (applyBtn) applyBtn.innerHTML = '<i class="ti ti-check me-1"></i> ' + meta.applyLabel;
          if (previewEl) previewEl.innerHTML = markdownToEditorHtml(data.text);

          if (modalEl && typeof bootstrap !== 'undefined') {
            aiModal = aiModal || new bootstrap.Modal(modalEl);
            aiModal.show();
          }
        } catch (err) {
          if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'error', title: 'Error de conexión', text: 'No se pudo contactar con el servidor.' });
          } else {
            alert('Error de conexión con el servidor.');
          }
        } finally {
          setButtonsBusy(btn, false);
        }
      });
    });

    if (copyBtn && previewEl) {
      copyBtn.addEventListener('click', async function() {
        try {
          await navigator.clipboard.writeText((previewEl.innerText || '').trim());
          const orig = copyBtn.innerHTML;
          copyBtn.innerHTML = '<i class="ti ti-check me-1"></i> Copiado';
          setTimeout(function() { copyBtn.innerHTML = orig; }, 1500);
        } catch (e) {}
      });
    }

    if (applyBtn && previewEl) {
      applyBtn.addEventListener('click', function() {
        const plain = (previewEl.innerText || '').trim();
        const html  = (previewEl.innerHTML || '').trim();
        if (!plain || !html || !reportQuill) return;

        const current = splitUnifiedHtml(reportQuill.root.innerHTML);
        const withImpressionHeading = function(block) {
          const val = (block || '').trim();
          if (!val) return '';
          return /^(<h[1-4]\b|<p>\s*<(strong|b)>)/i.test(val)
            ? val
            : ('<p><strong>Conclusión / Impresión Diagnóstica</strong></p>' + val);
        };

        if (currentAction === 'impression') {
          const findingsPart   = (current.findings || reportQuill.root.innerHTML).trim();
          const impressionPart = '<p><strong>Conclusión / Impresión Diagnóstica</strong></p>' + html;
          const newHtml = composeUnifiedHtml(current.clinical_history, findingsPart, impressionPart);
          reportQuill.clipboard.dangerouslyPasteHTML(newHtml);
        } else if (currentAction === 'format') {
          const impressionPart = withImpressionHeading(current.impression);
          const newHtml = composeUnifiedHtml(current.clinical_history, html, impressionPart);
          reportQuill.clipboard.dangerouslyPasteHTML(newHtml);
        } else if (currentAction === 'patient_summary') {
          const len = Math.max(0, reportQuill.getLength() - 1);
          reportQuill.clipboard.dangerouslyPasteHTML(len, '<p><br></p><p><strong>Resumen para el Paciente</strong></p>' + html);
        }

        syncUnifiedToTextareas();
        if (aiModal) aiModal.hide();
      });
    }
  })();
  <?php endif; ?>

  (function() {
    const previewBtn = document.getElementById('previewReportBtn');
    if (!previewBtn) return;

    const previewUrl = <?= json_encode(base_url('reports/preview/' . urlencode($studyUid))) ?>;
    let currentBlobUrl = null;

    function updateCsrfTokens(nextHash) {
      if (!nextHash) return;
      csrfTokenHash = nextHash;
      document.querySelectorAll('input[name="' + csrfTokenName + '"]').forEach(function(inp) {
        inp.value = nextHash;
      });
    }

    function getCurrentCsrfHash() {
      const inp = document.querySelector('input[name="' + csrfTokenName + '"]');
      return (inp && inp.value) ? inp.value : csrfTokenHash;
    }

    previewBtn.addEventListener('click', async function() {
      syncUnifiedToTextareas();
      const plainText = reportQuill ? reportQuill.getText().trim() : ((findingsTa ? findingsTa.value : '').trim());
      if (plainText.length < 5) {
        if (typeof Swal !== 'undefined') {
          Swal.fire({ icon: 'warning', title: 'Informe vacío', text: 'Escribe contenido en el informe antes de generar la vista previa.' });
        } else {
          alert('Escribe contenido en el informe antes de generar la vista previa.');
        }
        return;
      }

      // Abrir la pestaña síncronamente en el click para evitar bloqueo de popups en móvil/Safari.
      const previewWin = window.open('', '_blank');
      if (previewWin && previewWin.document) {
        previewWin.document.title = 'Generando vista previa...';
        previewWin.document.body.innerHTML = '<p style="font-family: system-ui, sans-serif; color: #475569; padding: 24px;">Generando vista previa del PDF…</p>';
      }

      const originalHtml = previewBtn.innerHTML;
      previewBtn.disabled = true;
      previewBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Generando...';

      try {
        const body = new URLSearchParams();
        body.set(csrfTokenName, getCurrentCsrfHash());
        body.set('clinical_history', clinicalTa ? clinicalTa.value : '');
        body.set('findings', findingsTa ? findingsTa.value : '');
        body.set('impression', impressionTa ? impressionTa.value : '');

        const resp = await fetch(previewUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: body.toString()
        });

        updateCsrfTokens(resp.headers.get('X-CSRF-Hash'));

        if (!resp.ok) {
          if (previewWin && !previewWin.closed) previewWin.close();
          const errData = await resp.json().catch(function() { return {}; });
          if (errData.csrf_hash) updateCsrfTokens(errData.csrf_hash);
          const msg = errData.error || 'No se pudo generar la vista previa del PDF.';
          if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'error', title: 'Error en vista previa', text: msg });
          } else {
            alert(msg);
          }
          return;
        }

        const pdfBlob = await resp.blob();
        if (currentBlobUrl) {
          URL.revokeObjectURL(currentBlobUrl);
        }
        currentBlobUrl = URL.createObjectURL(pdfBlob);

        if (previewWin && !previewWin.closed) {
          previewWin.location.href = currentBlobUrl;
        } else {
          window.open(currentBlobUrl, '_blank');
        }
      } catch (err) {
        if (previewWin && !previewWin.closed) previewWin.close();
        if (typeof Swal !== 'undefined') {
          Swal.fire({ icon: 'error', title: 'Error de conexión', text: 'No se pudo contactar con el servidor para generar la vista previa.' });
        } else {
          alert('Error de conexión con el servidor.');
        }
      } finally {
        previewBtn.disabled = false;
        previewBtn.innerHTML = originalHtml;
      }
    });
  })();

  // Gestión de Imágenes Clave (Key Images): copiar/pegar (Ctrl+V/Cmd+V), drag&drop, subida, pie de figura y orden.
  (function() {
    const MAX_IMAGES = 3;
    const grid       = document.getElementById('keyImagesGrid');
    const dropzone   = document.getElementById('keyImagesDropzone');
    const countBadge = document.getElementById('keyImagesCountBadge');
    const statusEl   = document.getElementById('keyImagesStatus');
    const pickBtn    = document.getElementById('keyImagesPickBtn');
    const fileInput  = document.getElementById('keyImagesFileInput');
    if (!grid || !dropzone || !pickBtn || !fileInput) return;

    const uploadUrl  = <?= json_encode(base_url('reports/key-images/' . urlencode($studyUid) . '/upload')) ?>;
    const reorderUrl = <?= json_encode(base_url('reports/key-images/' . urlencode($studyUid) . '/reorder')) ?>;
    const baseImgUrl = <?= json_encode(base_url('reports/key-images')) ?>;

    let items = <?= json_encode(array_values(array_map(static function (array $img): array {
        return [
            'id'      => (int) $img['id'],
            'url'     => base_url('reports/key-images/' . (int) $img['id']),
            'caption' => (string) ($img['caption'] ?? ''),
        ];
    }, $keyImages ?? [])), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;

    let uploadingCount = 0;

    function syncCsrf(nextHash) {
      if (!nextHash) return;
      csrfTokenHash = nextHash;
      document.querySelectorAll('input[name="' + csrfTokenName + '"]').forEach(function(inp) {
        inp.value = nextHash;
      });
    }

    function currentCsrf() {
      const inp = document.querySelector('input[name="' + csrfTokenName + '"]');
      return (inp && inp.value) ? inp.value : csrfTokenHash;
    }

    function setStatus(text, isBusy) {
      if (!statusEl) return;
      if (!text) {
        statusEl.classList.add('d-none');
        statusEl.innerHTML = '';
        return;
      }
      statusEl.classList.remove('d-none');
      statusEl.innerHTML = isBusy
        ? '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>' + text
        : text;
    }

    function showError(msg) {
      if (typeof Swal !== 'undefined') {
        Swal.fire({ icon: 'error', title: 'Imágenes clave', text: msg });
      } else {
        alert(msg);
      }
    }

    function render() {
      grid.innerHTML = '';
      if (countBadge) countBadge.textContent = '(' + items.length + '/' + MAX_IMAGES + ')';
      pickBtn.disabled = items.length >= MAX_IMAGES || uploadingCount > 0;
      grid.classList.toggle('d-none', items.length === 0);
      grid.classList.toggle('mb-3', items.length > 0);

      items.forEach(function(item, idx) {
        const col = document.createElement('div');
        col.className = 'col-12 col-sm-4';

        const card = document.createElement('div');
        card.className = 'border rounded-2 bg-body p-1 h-100 d-flex flex-column';

        const thumbWrap = document.createElement('div');
        thumbWrap.className = 'position-relative rounded-1 overflow-hidden d-flex align-items-center justify-content-center mb-1';
        thumbWrap.style.cssText = 'height: 96px; background: #0f172a;';

        const img = document.createElement('img');
        img.src = item.url;
        img.alt = 'Fig. ' + (idx + 1);
        img.style.cssText = 'max-width: 100%; max-height: 96px; object-fit: contain; display: block;';
        thumbWrap.appendChild(img);

        const figBadge = document.createElement('span');
        figBadge.className = 'badge bg-dark bg-opacity-75 text-white position-absolute top-0 start-0 m-1';
        figBadge.style.fontSize = '0.65rem';
        figBadge.textContent = 'Fig. ' + (idx + 1);
        thumbWrap.appendChild(figBadge);

        const controls = document.createElement('div');
        controls.className = 'position-absolute top-0 end-0 m-1 d-flex gap-1';

        if (idx > 0) {
          const leftBtn = document.createElement('button');
          leftBtn.type = 'button';
          leftBtn.className = 'btn btn-xs btn-dark bg-opacity-75 border-0 p-0 d-flex align-items-center justify-content-center';
          leftBtn.style.cssText = 'width: 22px; height: 22px;';
          leftBtn.title = 'Mover a la izquierda';
          leftBtn.innerHTML = '<i class="ti ti-chevron-left" style="font-size: 0.75rem;"></i>';
          leftBtn.addEventListener('click', function() { moveItem(idx, idx - 1); });
          controls.appendChild(leftBtn);
        }

        if (idx < items.length - 1) {
          const rightBtn = document.createElement('button');
          rightBtn.type = 'button';
          rightBtn.className = 'btn btn-xs btn-dark bg-opacity-75 border-0 p-0 d-flex align-items-center justify-content-center';
          rightBtn.style.cssText = 'width: 22px; height: 22px;';
          rightBtn.title = 'Mover a la derecha';
          rightBtn.innerHTML = '<i class="ti ti-chevron-right" style="font-size: 0.75rem;"></i>';
          rightBtn.addEventListener('click', function() { moveItem(idx, idx + 1); });
          controls.appendChild(rightBtn);
        }

        const delBtn = document.createElement('button');
        delBtn.type = 'button';
        delBtn.className = 'btn btn-xs btn-danger border-0 p-0 d-flex align-items-center justify-content-center';
        delBtn.style.cssText = 'width: 22px; height: 22px;';
        delBtn.title = 'Eliminar imagen';
        delBtn.innerHTML = '<i class="ti ti-x" style="font-size: 0.75rem;"></i>';
        delBtn.addEventListener('click', function() { deleteItem(item.id); });
        controls.appendChild(delBtn);

        thumbWrap.appendChild(controls);
        card.appendChild(thumbWrap);

        const capInput = document.createElement('input');
        capInput.type = 'text';
        capInput.className = 'form-control form-control-sm';
        capInput.style.fontSize = '0.75rem';
        capInput.maxLength = 255;
        capInput.placeholder = 'Pie de figura (opcional)';
        capInput.value = item.caption || '';
        capInput.addEventListener('keydown', function(ev) {
          if (ev.key === 'Enter') {
            ev.preventDefault();
            capInput.blur();
          }
        });
        capInput.addEventListener('blur', function() {
          const nextVal = capInput.value.trim();
          if (nextVal !== (item.caption || '')) {
            saveCaption(item.id, nextVal);
          }
        });
        card.appendChild(capInput);

        col.appendChild(card);
        grid.appendChild(col);
      });
    }

    async function uploadFile(file) {
      if (items.length >= MAX_IMAGES) {
        showError('Máximo ' + MAX_IMAGES + ' imágenes clave por informe.');
        return;
      }
      uploadingCount++;
      setStatus('Subiendo imagen...', true);
      pickBtn.disabled = true;

      try {
        const fd = new FormData();
        fd.append(csrfTokenName, currentCsrf());
        fd.append('image', file, file.name || 'captura.png');

        const resp = await fetch(uploadUrl, {
          method: 'POST',
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
          body: fd
        });
        syncCsrf(resp.headers.get('X-CSRF-Hash'));
        const data = await resp.json().catch(function() { return {}; });
        if (data.csrf_hash) syncCsrf(data.csrf_hash);

        if (!resp.ok || !data.image) {
          showError(data.error || 'No se pudo guardar la imagen clave.');
          return;
        }

        items.push({
          id: data.image.id,
          url: data.image.url,
          caption: data.image.caption || ''
        });
        render();
        setStatus('Imagen añadida', false);
        setTimeout(function() { if (uploadingCount === 0) setStatus('', false); }, 1800);
      } catch (err) {
        showError('Error de conexión al subir la imagen.');
      } finally {
        uploadingCount = Math.max(0, uploadingCount - 1);
        if (uploadingCount === 0 && statusEl && statusEl.textContent.indexOf('Subiendo') !== -1) {
          setStatus('', false);
        }
        render();
      }
    }

    async function saveCaption(id, caption) {
      setStatus('Guardando pie...', true);
      try {
        const body = new URLSearchParams();
        body.set(csrfTokenName, currentCsrf());
        body.set('caption', caption);

        const resp = await fetch(baseImgUrl + '/' + id + '/caption', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: body.toString()
        });
        syncCsrf(resp.headers.get('X-CSRF-Hash'));
        const data = await resp.json().catch(function() { return {}; });
        if (data.csrf_hash) syncCsrf(data.csrf_hash);

        if (resp.ok) {
          const found = items.find(function(x) { return x.id === id; });
          if (found) found.caption = caption;
          setStatus('Pie guardado', false);
          setTimeout(function() { setStatus('', false); }, 1400);
        } else {
          setStatus('', false);
          showError(data.error || 'No se pudo guardar el pie de figura.');
        }
      } catch (err) {
        setStatus('', false);
      }
    }

    async function moveItem(fromIdx, toIdx) {
      if (toIdx < 0 || toIdx >= items.length) return;
      const moved = items.splice(fromIdx, 1)[0];
      items.splice(toIdx, 0, moved);
      render();

      try {
        const body = new URLSearchParams();
        body.set(csrfTokenName, currentCsrf());
        body.set('order', items.map(function(x) { return x.id; }).join(','));

        const resp = await fetch(reorderUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: body.toString()
        });
        syncCsrf(resp.headers.get('X-CSRF-Hash'));
        const data = await resp.json().catch(function() { return {}; });
        if (data.csrf_hash) syncCsrf(data.csrf_hash);
      } catch (err) {
        // Mantiene el estado local si hubo error transitorio
      }
    }

    async function deleteItem(id) {
      setStatus('Eliminando...', true);
      try {
        const body = new URLSearchParams();
        body.set(csrfTokenName, currentCsrf());

        const resp = await fetch(baseImgUrl + '/' + id + '/delete', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: body.toString()
        });
        syncCsrf(resp.headers.get('X-CSRF-Hash'));
        const data = await resp.json().catch(function() { return {}; });
        if (data.csrf_hash) syncCsrf(data.csrf_hash);

        if (!resp.ok) {
          showError(data.error || 'No se pudo eliminar la imagen.');
          return;
        }
        items = items.filter(function(x) { return x.id !== id; });
        render();
      } catch (err) {
        showError('Error de conexión al eliminar la imagen.');
      } finally {
        setStatus('', false);
      }
    }

    async function handleFiles(fileList) {
      const arr = Array.from(fileList || []).filter(function(f) {
        return f && f.type && f.type.indexOf('image/') === 0;
      });
      for (let i = 0; i < arr.length; i++) {
        if (items.length >= MAX_IMAGES) {
          showError('Solo se permiten hasta ' + MAX_IMAGES + ' imágenes clave por informe.');
          break;
        }
        await uploadFile(arr[i]);
      }
    }

    pickBtn.addEventListener('click', function() {
      fileInput.value = '';
      fileInput.click();
    });

    fileInput.addEventListener('change', function() {
      handleFiles(fileInput.files);
    });

    // Drag & drop sobre el recuadro de imágenes clave
    ['dragenter', 'dragover'].forEach(function(evtName) {
      dropzone.addEventListener(evtName, function(e) {
        e.preventDefault();
        e.stopPropagation();
        dropzone.classList.add('border-primary');
      });
    });
    ['dragleave', 'drop'].forEach(function(evtName) {
      dropzone.addEventListener(evtName, function(e) {
        e.preventDefault();
        e.stopPropagation();
        dropzone.classList.remove('border-primary');
      });
    });
    dropzone.addEventListener('drop', function(e) {
      if (e.dataTransfer && e.dataTransfer.files) {
        handleFiles(e.dataTransfer.files);
      }
    });

    // Pegar imagen desde el portapapeles (Ctrl+V / Cmd+V) en cualquier parte del editor
    window.addEventListener('paste', function(e) {
      const cd = e.clipboardData;
      if (!cd) return;
      const imageFiles = [];
      if (cd.items && cd.items.length) {
        for (let i = 0; i < cd.items.length; i++) {
          const it = cd.items[i];
          if (it.kind === 'file' && it.type && it.type.indexOf('image/') === 0) {
            const f = it.getAsFile();
            if (f) imageFiles.push(f);
          }
        }
      } else if (cd.files && cd.files.length) {
        for (let i = 0; i < cd.files.length; i++) {
          const f = cd.files[i];
          if (f && f.type && f.type.indexOf('image/') === 0) {
            imageFiles.push(f);
          }
        }
      }
      if (imageFiles.length > 0) {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();
        handleFiles(imageFiles);
        const sec = document.getElementById('keyImagesSection');
        if (sec && typeof sec.scrollIntoView === 'function') {
          sec.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
      }
    }, true);

    render();
  })();
</script>
<?= $this->endSection() ?>

<?= view('template/footer') ?>
