const usageOptions = document.querySelectorAll('[name="q1"]');
const laterQuestions = document.querySelectorAll('[data-research-after-use]');

function updateResearchQuestions() {
    const unused = document.querySelector('[name="q1"][value="1"]').checked;
    laterQuestions.forEach(question => {
        question.hidden = unused;
        question.querySelectorAll('input, textarea').forEach(input => { input.disabled = unused; });
        const section = question.closest('.research-section');
        if (!section.querySelector('[name="q1"]')) section.hidden = unused;
    });
}

usageOptions.forEach(option => option.addEventListener('change', updateResearchQuestions));
updateResearchQuestions();
