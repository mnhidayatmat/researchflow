const POLL_MS = 2500;

export function aiResult({ url, initial = null, onReady = null }) {
    return {
        result: initial,
        error: '',

        init() {
            if (this.pending) this.poll();
        },

        get pending() {
            return this.result?.status === 'pending';
        },

        async generate() {
            if (this.pending) return;
            this.error = '';
            const previous = this.result;
            this.result = { status: 'pending' };
            try {
                this.result = (await axios.post(url)).data;
                this.poll();
            } catch (error) {
                this.result = previous;
                this.error = error.response?.data?.error ?? 'The request could not be sent. Try again.';
            }
        },

        async poll() {
            while (this.pending) {
                await new Promise((resolve) => setTimeout(resolve, POLL_MS));
                try {
                    this.result = (await axios.get(`/api/ai/results/${this.result.id}`)).data;
                } catch (error) {
                    if (error.response) this.result = { ...this.result, status: 'failed' };
                }
            }
            if (this.result.status === 'failed') this.error = 'The AI could not finish this. Try again in a moment.';
            else onReady?.call(this, this.result.output);
        },
    };
}
