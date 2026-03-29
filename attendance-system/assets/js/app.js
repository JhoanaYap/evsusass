function sectionsByYear(yearLevel) {
    const map = {
        '1st Year': ['1A', '1B', '1C', '1D'],
        '2nd Year': ['2A', '2B', '2C', '2D'],
        '3rd Year': ['3A', '3B', '3C', '3D'],
        '4th Year': ['4A', '4B', '4C', '4D']
    };

    return map[yearLevel] || [];
}

function bindSectionByYear(yearSelectId, sectionSelectId) {
    const yearSelect = document.getElementById(yearSelectId);
    const sectionSelect = document.getElementById(sectionSelectId);

    if (!yearSelect || !sectionSelect) {
        return;
    }

    const refresh = () => {
        const selected = sectionSelect.dataset.current || sectionSelect.value;
        sectionSelect.innerHTML = '<option value="">Select section</option>';

        sectionsByYear(yearSelect.value).forEach((section) => {
            const opt = document.createElement('option');
            opt.value = section;
            opt.textContent = section;
            if (selected === section) {
                opt.selected = true;
            }
            sectionSelect.appendChild(opt);
        });
    };

    yearSelect.addEventListener('change', refresh);
    refresh();
}

function setAllAttendance(status) {
    document.querySelectorAll('.attendance-select').forEach((select) => {
        select.value = status;
    });
}

function bindStudentIdMask(inputId) {
    const input = document.getElementById(inputId);

    if (!input) {
        return;
    }

    const formatStudentId = (rawValue) => {
        const digits = rawValue.replace(/\D/g, '').slice(0, 9);
        const yearPart = digits.slice(0, 4);
        const serialPart = digits.slice(4);

        if (digits.length === 0) {
            return '';
        }

        if (digits.length <= 4) {
            return `${yearPart}${digits.length === 4 ? '-' : ''}`;
        }

        return `${yearPart}-${serialPart}`;
    };

    input.addEventListener('input', () => {
        input.value = formatStudentId(input.value);
    });

    input.addEventListener('keydown', (event) => {
        if (event.key !== 'Backspace' && event.key !== 'Delete') {
            return;
        }

        const cursor = input.selectionStart ?? 0;
        if (input.value[cursor - 1] === '-' || input.value[cursor] === '-') {
            event.preventDefault();
        }
    });

    // Normalize any prefilled value from edit mode.
    input.value = formatStudentId(input.value);
}

document.addEventListener('DOMContentLoaded', () => {
    bindSectionByYear('year_level', 'section');
    bindStudentIdMask('student_id_input');

    document.querySelectorAll('[data-section-year-target]').forEach((yearSelect) => {
        const targetId = yearSelect.getAttribute('data-section-year-target');
        if (targetId) {
            bindSectionByYear(yearSelect.id, targetId);
        }
    });

    const sidebar = document.getElementById('sidebar');
    const toggle = document.getElementById('sidebarToggle');
    const backdrop = document.getElementById('sidebarBackdrop');
    const contentArea = document.querySelector('.content-area');

    if (contentArea) {
        const animTargets = contentArea.querySelectorAll('.card, .table-responsive, .alert');
        animTargets.forEach((el, index) => {
            const delay = Math.min(index * 55, 420);
            el.style.animationDelay = `${delay}ms`;
        });

        requestAnimationFrame(() => {
            contentArea.classList.add('is-loaded');
        });
    }

    if (!sidebar || !toggle || !backdrop) {
        return;
    }

    const closeSidebar = () => {
        sidebar.classList.remove('open');
        backdrop.classList.remove('open');
    };

    toggle.addEventListener('click', () => {
        sidebar.classList.toggle('open');
        backdrop.classList.toggle('open');
    });

    backdrop.addEventListener('click', closeSidebar);
});
