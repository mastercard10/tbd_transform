<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Extracteur PDF</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f7f6; font-family: 'Segoe UI', sans-serif; }
        .card { border: none; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
        .file-item { padding: 10px; border-bottom: 1px solid #eee; display: flex; align-items: center; }
        .pdf-icon { color: #e74c3c; font-size: 1.5rem; margin-right: 15px; }
        .status-badge { font-size: 0.8rem; padding: 2px 8px; border-radius: 10px; }
        #logConsole { max-height: 200px; overflow-y: auto; background: #2c3e50; color: #ecf0f1; font-family: monospace; padding: 10px; border-radius: 5px; font-size: 0.85rem; }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <h2 class="text-center mb-4"><i class="fas fa-file-invoice-dollar text-primary"></i> Automate PDF</h2>
            
            <div class="card p-4 mb-4">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <label class="form-label fw-bold">Dossier source :</label>
                        <input type="file" class="form-control" id="folderPath" webkitdirectory directory multiple>
                    </div>
                    <div class="col-md-4 d-flex gap-2 mt-4">
                        <button class="btn btn-primary w-100" id="scanBtn"><i class="fas fa-plane me-1"></i> Envoyer</button>
                        <button class="btn btn-outline-secondary" id="clearBtn"><i class="fas fa-sync"></i></button>
                    </div>
                </div>
            </div>

            <div id="progressContainer" style="display:none;" class="mb-3">
            <div class="d-flex justify-content-between mb-1">
                    <span class="fw-bold" id="progressText">Traitement : 0%</span>
                    <span id="progressCount">0/0</span>
                </div>
                <div class="progress" style="height: 10px;">
                    <div id="progressBar" class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%"></div>
                </div>
            </div>

            <div id="mainContent" style="display:none;">
                <div class="card p-3 mb-3">
                    <h6 class="border-bottom pb-2">Logs de traitement :</h6>
                    <div id="logConsole"></div>
                </div>
                
                <div class="card p-0 overflow-hidden">
                    <div class="p-3 bg-light border-bottom d-flex justify-content-between align-items-center">
                        <span class="fw-bold"><i class="fas fa-list"></i> Liste des fichiers</span>
                        <span class="badge bg-secondary" id="fileCount">0 fichiers</span>
                    </div>
                    <div id="filesList"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(function() {

    const $log = $('#logConsole');

    function addLog(msg, type = 'info') {
        const color = type === 'error' ? '#e74c3c' : (type === 'success' ? '#2ecc71' : '#ecf0f1');
        $log.append(`<div style="color:${color}">[${new Date().toLocaleTimeString()}] ${msg}</div>`);
        $log.scrollTop($log[0].scrollHeight);
    }
    
    async function processFilesInBatches(files, batchSize = 10) {
    let processedCount = 0;
    const totalFiles = files.length;

    const updateProgress = () => {
        const percent = Math.round((processedCount / totalFiles) * 100);
        $('#progressBar').css('width', percent + '%');
        $('#progressText').text(`Traitement : ${percent}%`);
        $('#progressCount').text(`${processedCount}/${totalFiles}`);
        if (processedCount === totalFiles) {
            $('#progressBar').removeClass('progress-bar-animated').addClass('bg-success');
            addLog("--- Traitement terminé ---", 'success');
        }
    };

    // Découper en lots
    for (let i = 0; i < totalFiles; i += batchSize) {
        const batch = files.slice(i, i + batchSize);

        await Promise.all(batch.map((file, index) => new Promise((resolve) => {
            const formData = new FormData();
            formData.append('pdf_file', file);
            formData.append('relative_path', file.webkitRelativePath || file.name);

            const fileRowId = `file-${i + index}`;
            $('#filesList').append(`
                <div class="file-item" id="${fileRowId}">
                    <i class="fas fa-file-pdf pdf-icon"></i>
                    <div class="flex-grow-1">
                        <div class="fw-bold">${file.webkitRelativePath}</div>
                        <small class="text-muted">Analyse en cours...</small>
                    </div>
                    <div class="status-indicator"><div class="spinner-border spinner-border-sm text-primary"></div></div>
                </div>
            `);

            $.ajax({
                url: 'upload.php',
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
            }).done(function(resp) {
                if (resp.status === 'success') {
                    $(`#${fileRowId} .status-indicator`).html('<i class="fas fa-check-circle text-success"></i>');
                    $(`#${fileRowId} small`).text(`Renommé en : ${resp.new_name}`).addClass('text-success');
                    addLog(`Succès : ${file.name} -> ${resp.new_name}`, 'success');
                } else {
                    $(`#${fileRowId} .status-indicator`).html('<i class="fas fa-times-circle text-danger"></i>');
                    addLog(`Erreur : ${file.name} (${resp.message || 'Contenu non trouvé'})`, 'error');
                }
            }).fail(function() {
                $(`#${fileRowId} .status-indicator`).html('<i class="fas fa-exclamation-triangle text-warning"></i>');
                addLog(`Échec réseau : ${file.name}`, 'error');
            }).always(function() {
                processedCount++;
                updateProgress();
                resolve();
            });
        })));
    }
}

$('#scanBtn').on('click', function() {
    const files = Array.from(document.getElementById('folderPath').files)
        .filter(f => f.name.toLowerCase().endsWith('.pdf'));
    if (files.length === 0) return alert("Sélectionnez un dossier contenant des PDF !");
    $('#mainContent, #progressContainer').show();
    $('#filesList, #logConsole').empty();
    processFilesInBatches(files, 10); // 10 fichiers en parallèle
});

});

</script>
</body>
</html>