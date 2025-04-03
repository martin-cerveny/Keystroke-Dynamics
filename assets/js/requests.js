class RequestQueue {
    constructor() {
        this.queue = Promise.resolve();
    }

    enqueue(task) {
        this.queue = this.queue.then(() => task()).catch(() => {});
        return this.queue;
    }

    post(url, payloadOrFn, onSuccess = () => {}, before = () => {}, after = () => {}, xWPNonce = undefined) {
        return this.enqueue(() => {
            const payload = (typeof payloadOrFn === 'function') ? payloadOrFn() : payloadOrFn;
            before();
            const headers = {
                "Content-Type": "application/json"
            };
            if (xWPNonce) {
                headers["X-WP-Nonce"] = xWPNonce;
            }
            return fetch(url, {
                method: 'POST',
                headers: headers,
                body: JSON.stringify(payload)
            })
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => onSuccess(data))
                .catch(error => {
                    console.error("Fetch error:", error);
                })
                .finally(() => {
                    after();
                });
        });
    }
}
