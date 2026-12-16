import Gantt from 'frappe-gantt';
import '../../css/gantt.css';

const toDateString = (date) =>
    `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;

const escapeHtml = (text) => {
    const node = document.createElement('div');
    node.textContent = text;
    return node.innerHTML;
};

export function ganttChartApp({ studentId, active = false }) {
    let gantt = null;

    return {
        loading: true,
        tasks: [],
        started: false,
        loadError: false,
        active,
        studentId,
        viewMode: 'Month',
        statusColors: {
            'backlog': '#A8A29E',
            'planned': '#3B82F6',
            'in_progress': '#F59E0B',
            'waiting_review': '#F97316',
            'revision': '#8B5CF6',
            'completed': '#10B981'
        },
        priorityOptions: [
            { value: 'low',    label: 'Low',    text: '' },
            { value: 'medium', label: 'Medium', text: '!text-info' },
            { value: 'high',   label: 'High',   text: '!text-warning' },
            { value: 'urgent', label: 'Urgent', text: '!text-danger' },
        ],
        datePresets: [
            { label: 'Tomorrow',     days: 1 },
            { label: 'Next week',    days: 7 },
            { label: 'In 2 weeks',   days: 14 },
            { label: 'In 1 month',   days: 30 },
            { label: 'End of month', endOfMonth: true },
        ],
        showTaskModal: false,
        taskSubmitting: false,
        taskError: '',
        newTask: {
            title: '',
            start_date: '',
            due_date: '',
            priority: 'medium',
            status: 'planned',
            description: '',
            milestone_id: ''
        },

        async init() {
            if (this.active) await this.show();
            this.$watch('activeTab', (tab) => tab === 'gantt' && this.show());
        },

        async show() {
            if (this.started) return;
            this.started = true;
            try {
                await this.loadTasks();
            } catch (error) {
                console.error('Timeline failed to load:', error);
                this.loadError = true;
            }
            this.loading = false;
            // x-show reveals the panel a frame later, and a hidden panel cannot be scrolled.
            requestAnimationFrame(() => requestAnimationFrame(() => this.renderGantt()));
        },

        renderGantt() {
            const container = document.getElementById('gantt-chart-container');
            if (!container) return;

            container.innerHTML = '';
            gantt = null;
            if (this.tasks.length === 0) return;

            gantt = new Gantt(container, JSON.parse(JSON.stringify(this.tasks)), {
                view_mode: this.viewMode,
                date_format: 'YYYY-MM-DD',
                header_height: 48,
                bar_height: 28,
                bar_corner_radius: 4,
                padding: 28,
                popup_trigger: 'mouseover',
                custom_popup_html: (task) => `<div class="title">${escapeHtml(task.name)}</div><div class="subtitle">${this.formatDateRange(task.start, task.end)}</div>`,
                on_date_change: (task, start, end) => this.save(task, 'dates', { start_date: toDateString(start), due_date: toDateString(end) }),
                on_progress_change: (task, progress) => this.save(task, 'progress', { progress }),
                on_click: (task) => { window.location.href = `/students/${this.studentId}/tasks/${task.task_id}`; },
            });
            this.scrollToStart();
            this.initScrollSync();
        },

        async save(task, field, payload) {
            const row = this.tasks.find((t) => t.task_id === task.task_id);
            try {
                await axios.put(`/api/tasks/${task.task_id}/${field}`, payload);
                if (field === 'dates') Object.assign(row, { start: payload.start_date, end: payload.due_date });
                else row.progress = payload.progress;
            } catch (error) {
                this.refresh();
            }
        },

        setView(mode) {
            this.viewMode = mode;
            gantt?.change_view_mode(mode);
            this.scrollToStart();
        },

        // Show today with some room on the left, or the first task if everything is in the future.
        scrollToStart() {
            const timeline = document.querySelector('.gantt-timeline');
            if (!gantt || !timeline) return;
            const first = new Date(`${this.tasks[0].start}T00:00`);
            const target = first > new Date() ? first : new Date(Math.max(first, Date.now() - { Day: 5, Week: 21, Month: 45 }[this.viewMode] * 864e5));
            const index = gantt.dates.findIndex((date) => date > target);
            timeline.scrollLeft = Math.max(0, (index - 1) * gantt.options.column_width - 24);
        },

        async loadTasks() {
            const response = await axios.get('/api/students/' + this.studentId + '/tasks/gantt');
            this.tasks = response.data.sort((a, b) => {
                if (a.start !== b.start) return new Date(a.start) - new Date(b.start);
                return a.name.localeCompare(b.name);
            });
        },

        initScrollSync() {
            const taskList = document.querySelector('.gantt-task-list');
            const timeline = document.querySelector('.gantt-timeline');

            if (!taskList || !timeline || taskList.dataset.scrollBound === 'true') {
                return;
            }

            let syncing = false;

            taskList.addEventListener('scroll', () => {
                if (syncing) return;
                syncing = true;
                timeline.scrollTop = taskList.scrollTop;
                requestAnimationFrame(() => { syncing = false; });
            });

            timeline.addEventListener('scroll', () => {
                if (syncing) return;
                syncing = true;
                taskList.scrollTop = timeline.scrollTop;
                requestAnimationFrame(() => { syncing = false; });
            });

            taskList.dataset.scrollBound = 'true';
        },

        formatDateRange(start, end) {
            const startDate = new Date(start);
            const endDate = new Date(end);

            if (startDate.getMonth() === endDate.getMonth() && startDate.getFullYear() === endDate.getFullYear()) {
                return startDate.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) + ' - ' + endDate.getDate();
            }

            return startDate.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) + ' - ' +
                endDate.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
        },

        refresh() {
            this.loadTasks().then(() => {
                this.loadError = false;
                this.$nextTick(() => this.renderGantt());
            }).catch(() => { this.loadError = true; });
        },

        applyDuePreset(preset) {
            const now = new Date();
            const target = preset.endOfMonth
                ? new Date(now.getFullYear(), now.getMonth() + 1, 0)
                : new Date(now.getFullYear(), now.getMonth(), now.getDate() + (preset.days || 0));
            if (!this.newTask.start_date) this.newTask.start_date = toDateString(now);
            this.newTask.due_date = toDateString(target);
        },

        // Task Modal Functions
        openTaskModal(preselectedDate = null) {
            this.showTaskModal = true;
            this.taskError = '';

            if (preselectedDate) {
                this.newTask.start_date = preselectedDate;
                this.newTask.due_date = preselectedDate;
            } else {
                // Default to today and 7 days from now
                const today = toDateString(new Date());
                const nextWeek = new Date();
                nextWeek.setDate(nextWeek.getDate() + 7);
                this.newTask.start_date = today;
                this.newTask.due_date = toDateString(nextWeek);
            }

            // Focus on name field after modal opens
            this.$nextTick(() => {
                document.querySelector('input[name="title"]')?.focus();
            });
        },

        closeTaskModal() {
            this.showTaskModal = false;
            this.taskError = '';
            this.resetTaskForm();
        },

        resetTaskForm() {
            this.newTask = {
                title: '',
                start_date: '',
                due_date: '',
                priority: 'medium',
                status: 'planned',
                description: '',
                milestone_id: ''
            };
        },

        async createTask() {
            this.taskSubmitting = true;
            this.taskError = '';

            try {
                const response = await axios.post('/students/' + this.studentId + '/tasks', this.newTask);

                    this.closeTaskModal();

                // Reload tasks and re-render
                await this.loadTasks();
                this.renderGantt();
            } catch (error) {
                this.taskError = error.response?.data?.message || 'Failed to create task. Please try again.';
            } finally {
                this.taskSubmitting = false;
            }
        },

        handleTimelineClick(event) {
            if (!gantt || event.target.closest('.bar-wrapper')) return;

            const x = (event.clientX - gantt.$svg.getBoundingClientRect().left) / gantt.options.column_width;
            const from = gantt.dates[Math.floor(x)];
            if (!from) return;
            const to = gantt.dates[Math.floor(x) + 1] ?? from;
            this.openTaskModal(toDateString(new Date(from.getTime() + (x % 1) * (to - from))));
        },

        svgMarkup() {
            const source = gantt.$svg;
            const copy = source.cloneNode(true);
            const nodes = copy.querySelectorAll('*');
            const properties = ['fill', 'stroke', 'stroke-width', 'font-size', 'font-weight', 'font-family', 'text-anchor', 'dominant-baseline', 'display', 'opacity'];
            source.querySelectorAll('*').forEach((node, i) => {
                const style = getComputedStyle(node);
                properties.forEach((name) => nodes[i].style.setProperty(name, style.getPropertyValue(name)));
            });

            const wrappers = [...source.querySelectorAll('.bar')];
            const left = Math.max(0, Math.min(...wrappers.map((bar) => bar.getBBox().x)) - 40);
            const right = Math.max(...wrappers.map((bar) => bar.getBBox().x + bar.getBBox().width)) + 40;
            const height = source.getBBox().height;
            const label = 240;
            const width = Math.max(right - left, 400);
            const dark = document.documentElement.classList.contains('dark');
            const ink = dark ? '#F5F5F7' : '#1C1917';
            const names = this.tasks.map((task, i) => {
                const name = task.name.length > 32 ? `${task.name.slice(0, 31)}…` : task.name;
                return `<text x="12" y="${62 + i * 56 + 32}" font-size="13" font-family="sans-serif" fill="${ink}">${escapeHtml(name)}</text>`;
            }).join('');
            copy.setAttribute('x', label);
            copy.setAttribute('y', 0);
            copy.setAttribute('width', width);
            copy.setAttribute('height', height);
            copy.setAttribute('viewBox', `${left} 0 ${width} ${height}`);

            return {
                width: label + width,
                height,
                svg: `<svg xmlns="http://www.w3.org/2000/svg" width="${label + width}" height="${height}" viewBox="0 0 ${label + width} ${height}"><rect width="100%" height="100%" fill="${dark ? '#1C1C1E' : '#FFFFFF'}"/>${names}${new XMLSerializer().serializeToString(copy)}</svg>`,
            };
        },

        exportImage() {
            const { svg, width, height } = this.svgMarkup();
            const image = new Image();
            image.onload = () => {
                const scale = Math.min(2, 16000 / width);
                const canvas = document.createElement('canvas');
                canvas.width = width * scale;
                canvas.height = height * scale;
                canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
                const link = document.createElement('a');
                link.download = `timeline-${toDateString(new Date())}.png`;
                link.href = canvas.toDataURL('image/png');
                link.click();
            };
            image.src = `data:image/svg+xml;charset=utf-8,${encodeURIComponent(svg)}`;
        },

        exportPdf() {
            const { svg } = this.svgMarkup();
            const frame = document.createElement('iframe');
            frame.style.cssText = 'position:fixed;width:0;height:0;border:0';
            document.body.appendChild(frame);
            const doc = frame.contentDocument;
            doc.write(`<!DOCTYPE html><title>Timeline</title><style>@page{size:A4 landscape;margin:12mm}body{margin:0;-webkit-print-color-adjust:exact;print-color-adjust:exact}svg{max-width:100%;height:auto}</style>${svg}`);
            doc.close();
            frame.contentWindow.onafterprint = () => frame.remove();
            frame.contentWindow.print();
        },
    };
}
