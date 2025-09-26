function convertToUpperCase(input) {
    if (input && input.classList.contains('uppercase-input') && typeof input.value === 'string' && input.name !== 'password') {
        console.log(`Converting to uppercase for input: ${input.name}`);
        input.value = input.value.toUpperCase();
    }
}

const container = document.getElementById('booking-form-container');
container.addEventListener('input', function(e) {
    const target = e.target;
    if (target.tagName.toLowerCase() === 'input' && target.type === 'text') {
        target.value = target.value.toUpperCase();
    }
});

 

//function to convert to upper case 
function convertToUpperCase(input) {
    input.value = input.value.toUpperCase();
}

    // Validate password confirmation
    if (currentStep.id === 'step1') {
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        if (password !== confirmPassword) {
            isValid = false;
            document.getElementById('confirm_password').classList.add('is-invalid');
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Passwords do not match.',
                    confirmButtonColor: '#dfa974'
                });
            }
            return;
        }
    }

    if (!isValid) {
        console.log('Validation failed for current step');
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Please fill all required fields.',
                confirmButtonColor: '#dfa974'
            });
        }
        return;
    }

    console.log(`Moving from step ${stepNumber} to step ${stepNumber + 1}`);
    currentStep.classList.remove('active');
    currentStep.style.display = 'none';
    nextStep.classList.add('active');
    nextStep.style.display = 'block';
    updateStepWizard(stepNumber + 1);


function prevStep() {
    console.log('prevStep called at', new Date().toISOString());
    const steps = document.querySelectorAll('.form-step');
    console.log(`Found ${steps.length} form steps`);
    steps.forEach(step => {
        console.log(`Step ${step.dataset.step || step.id}:`, step.style.display);
    });

    const currentStep = document.querySelector('.form-step.active');
    if (!currentStep) {
        console.error('No active form step found');
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'No active form step found.',
                confirmButtonColor: '#dfa974'
            });
        }
        return;
    }

    const stepNumber = parseInt(currentStep.dataset.step || currentStep.id.replace('step', ''));
    if (stepNumber <= 1) {
        console.log('Already at the first step');
        return;
    }

    const prevStep = document.querySelector(`.form-step[data-step="${stepNumber - 1}"], .form-step[id="step${stepNumber - 1}"]`);
    if (!prevStep) {
        console.error(`Previous step ${stepNumber - 1} not found`);
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: `Previous step not found.`,
                confirmButtonColor: '#dfa974'
            });
        }
        return;
    }

    console.log(`Moving from step ${stepNumber} to step ${stepNumber - 1}`);
    currentStep.classList.remove('active');
    currentStep.style.display = 'none';
    prevStep.classList.add('active');
    prevStep.style.display = 'block';
    updateStepWizard(stepNumber - 1);
}

document.getElementById("booking-form").addEventListener("submit", function(e) {
    e.preventDefault();

    let location = document.getElementById("location").value;

    fetch("index.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "location=" + encodeURIComponent(location)
    })
    .then(response => response.text())
    .then(data => {
        document.getElementById("room-results").innerHTML = data;

        // refresh set-bg images
        document.querySelectorAll('.set-bg').forEach(el => {
            let bg = el.getAttribute('data-setbg');
            el.style.backgroundImage = "url(" + bg + ")";
        });
    });
});

