(() => {
    const page = document.body;
    const button = document.getElementById("connection-retry");
    const label = document.getElementById("connection-button-label");
    const title = document.getElementById("connection-title");
    const description = document.getElementById("connection-description");
    const status = document.getElementById("connection-status");
    const information = document.getElementById("connection-retry-status");
    const countdown = document.getElementById("connection-countdown");
    const progress = document.getElementById("connection-progress");
    const meter = document.querySelector(".retry-track");
    const baseDelay = Math.max(5, Number(page.dataset.retrySeconds) || 10);
    let attempts = 0;
    let timer = null;
    let redirectTimer = null;
    let controller = null;
    let stopped = false;
    let nextAttempt = 0;
    let interval = baseDelay;

    function setState(next, heading, copy, statusText, buttonText) {
        page.dataset.state = next;
        title.textContent = heading;
        description.textContent = copy;
        status.textContent = statusText;
        label.textContent = buttonText;
        document.title = heading;
    }

    function stopTimer() {
        window.clearTimeout(timer);
        timer = null;
    }

    function schedule() {
        if (stopped || controller || document.hidden) return;
        interval = Math.min(60, baseDelay * Math.pow(2, Math.min(attempts, 3)));
        nextAttempt = Date.now() + interval * 1000;
        tick();
    }

    function tick() {
        if (stopped || document.hidden) return;
        const remaining = Math.max(0, Math.ceil((nextAttempt - Date.now()) / 1000));
        countdown.textContent = "Next retry in " + remaining + " seconds";
        const completed = Math.max(0, Math.min(100, 100 * (1 - (nextAttempt - Date.now()) / (interval * 1000))));
        progress.style.width = completed + "%";
        meter.setAttribute("aria-valuenow", String(Math.round(completed)));
        if (!remaining) { check(true); return; }
        timer = window.setTimeout(tick, 250);
    }

    function pauseSvg(paused) {
        const svg = document.querySelector(".network-scene svg");
        if (paused) svg.pauseAnimations();
        else svg.unpauseAnimations();
    }

    async function check(automatic) {
        if (stopped || controller || document.hidden) return;
        stopTimer();
        button.disabled = true;
        countdown.textContent = "";
        const reconnecting = automatic || attempts > 0;
        setState(reconnecting ? "reconnecting" : "checking",
            reconnecting ? "Reconnecting" : "Checking Connection",
            reconnecting ? "We're trying to restore your connection." : "Please wait while we check your connection.",
            "Checking service connection", reconnecting ? "Reconnecting…" : "Checking…");
        controller = new AbortController();
        const timeout = window.setTimeout(() => controller && controller.abort(), 12000);
        try {
            const response = await fetch(window.location.href, {
                method: "GET", credentials: "same-origin", cache: "no-store", redirect: "error",
                headers: {"Accept": "application/json", "X-Connection-Check": "1", "X-Requested-With": "XMLHttpRequest"},
                signal: controller.signal
            });
            if (response.status === 401 || response.status === 403) {
                stopped = true;
                setState("disconnected", response.status === 401 ? "Session Expired" : "Access Unavailable",
                    response.status === 401 ? "Please sign in again to continue." : "Your access could not be confirmed. Please contact your administrator.",
                    "Service is reachable", "Continue");
                information.textContent = "Automatic checks have stopped.";
                return;
            }
            const result = response.ok ? await response.json() : null;
            if (result && result.connection === "restored") {
                stopped = true;
                setState("restored", "Connection Restored", "Your connection has been restored.",
                    "Connected", "Continue");
                information.textContent = "Returning to your page in 3 seconds…";
                let remaining = 3;
                function returnToPage() {
                    remaining--;
                    if (remaining <= 0) {
                        window.location.assign(window.location.href);
                        return;
                    }
                    information.textContent = "Returning to your page in " + remaining + " seconds…";
                    redirectTimer = window.setTimeout(returnToPage, 1000);
                }
                redirectTimer = window.setTimeout(returnToPage, 1000);
                progress.style.width = "100%";
                meter.setAttribute("aria-valuenow", "100");
                return;
            }
            throw new Error("unavailable");
        } catch (error) {
            if (stopped) return;
            attempts++;
            const offline = navigator.onLine === false;
            setState("disconnected", "Connection Lost",
                offline ? "Your browser is offline. Please check your network connection and try again."
                    : "We're unable to connect to the server. Please check your network connection and try again.",
                offline ? "Browser offline" : error.name === "AbortError" ? "Connection check timed out" : "Service connection unavailable",
                "Try Again");
            information.textContent = "Automatically checking connection…";
        } finally {
            window.clearTimeout(timeout);
            controller = null;
            button.disabled = false;
            if (!stopped) schedule();
        }
    }

    function retry() {
        if (stopped) {
            window.clearTimeout(redirectTimer);
            // GET navigation only. Never replay the original transaction.
            window.location.assign(window.location.href);
            return;
        }
        check(false);
    }

    function visibility() {
        page.dataset.paused = String(document.hidden);
        pauseSvg(document.hidden || window.matchMedia("(prefers-reduced-motion: reduce)").matches);
        if (document.hidden) stopTimer();
        else if (!stopped && !controller) schedule();
    }

    function online() { if (!stopped) check(true); }
    function cleanup() {
        window.clearTimeout(redirectTimer);
        stopped = true;
        stopTimer();
        if (controller) controller.abort();
        button.removeEventListener("click", retry);
        document.removeEventListener("visibilitychange", visibility);
        window.removeEventListener("online", online);
    }

    button.addEventListener("click", retry);
    document.addEventListener("visibilitychange", visibility);
    window.addEventListener("online", online);
    window.addEventListener("pagehide", cleanup, {once: true});
    window.addEventListener("pageshow", event => {
        if (!event.persisted) return;
        button.addEventListener("click", retry);
        if (page.dataset.state !== "restored" && label.textContent !== "Continue") stopped = false;
        document.addEventListener("visibilitychange", visibility);
        window.addEventListener("online", online);
        window.addEventListener("pagehide", cleanup, {once: true});
        visibility();
    });
    visibility();
})();
