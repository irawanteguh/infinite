function appAvatarUrl(filename) {
    const safeFilename = typeof filename === "string" && /^[A-Za-z0-9_-]{1,64}\.jpg$/.test(filename) ? filename : "blank.png";
    return `${url}assets/media/avatars/${safeFilename}`;
}

function renderteam(picindikator, maxShow = 5, avatarFiles = {}) {
    const avatarDefault = appAvatarUrl();

    if (!picindikator) return "-";

    const arr = picindikator.split(";").filter(x => x.trim() !== "");

    let html = "<div class='symbol-group symbol-hover'>";

    arr.slice(0, maxShow).forEach(function(item){

        const data   = item.split(":");
        const userid = data[0] || "";
        const nama   = data[1] || "-";
        const avatar = appAvatarUrl(avatarFiles[userid]);

        html += `
            <div class="symbol symbol-35px symbol-circle"
                 data-bs-toggle="tooltip"
                 title="${nama}">
                <img loading="lazy" decoding="async" src="${avatar}"
                     alt="${nama}"
                     onerror="this.onerror=null;this.src='${avatarDefault}';">
            </div>
        `;
    });

    if (arr.length > maxShow) {
        html += `
            <div class="symbol symbol-35px symbol-circle">
                <span class="symbol-label bg-light-primary text-primary fw-bold">
                    +${arr.length - maxShow}
                </span>
            </div>
        `;
    }

    html += "</div>";

    return html;
}

function badgeDimensiMutu(status, text, color) {
    if (status !== "Y") return "";
    return "<span class='badge badge-light-" + color + " me-1 mb-1'>" + text + "</span>";
}

function formathtml(text) {
    return (text || '').replace(/\r\n|\r|\n/g, '<br>');
}
