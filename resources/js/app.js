import './bootstrap';
import Alpine from 'alpinejs';
import { aiResult } from './modules/ai-result.js';

window.Alpine = Alpine;
window.aiResult = aiResult;

async function start() {
    if (document.querySelector('[x-data^="initKanbanBoard"]')) {
        const [{ initKanbanBoard }, { ganttChartApp }] = await Promise.all([
            import('./modules/kanban.js'),
            import('./modules/gantt.js'),
        ]);
        Object.assign(window, { initKanbanBoard, ganttChartApp });
    }

    Alpine.start();
}

start();
