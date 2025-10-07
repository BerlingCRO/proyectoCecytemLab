// Animaciones y funcionalidades profesionales
document.addEventListener('DOMContentLoaded', function() {
    
    // Efecto de escritura para títulos
    const typeWriter = (element, text, speed = 100) => {
        let i = 0;
        element.innerHTML = '';
        const timer = setInterval(() => {
            if (i < text.length) {
                element.innerHTML += text.charAt(i);
                i++;
            } else {
                clearInterval(timer);
            }
        }, speed);
    };

    // AOS (Animate On Scroll) simple
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);

    // Aplicar animaciones a las cards
    document.querySelectorAll('.card, .stats-card').forEach(card => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(30px)';
        card.style.transition = 'all 0.6s ease-out';
        observer.observe(card);
    });

    // Efectos hover mejorados para botones
    document.querySelectorAll('.btn').forEach(btn => {
        btn.addEventListener('mouseenter', function(e) {
            const x = e.pageX - this.offsetLeft;
            const y = e.pageY - this.offsetTop;
            
            this.style.setProperty('--x', x + 'px');
            this.style.setProperty('--y', y + 'px');
        });
    });

    // Contadores animados para estadísticas
    const animateCounters = () => {
        const counters = document.querySelectorAll('.display-4');
        counters.forEach(counter => {
            const target = +counter.innerText;
            const increment = target / 100;
            let current = 0;
            
            const updateCounter = () => {
                if (current < target) {
                    current += increment;
                    counter.innerText = Math.ceil(current);
                    setTimeout(updateCounter, 20);
                } else {
                    counter.innerText = target;
                }
            };
            updateCounter();
        });
    };

    // Ejecutar contadores cuando sean visibles
    const counterObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                animateCounters();
                counterObserver.unobserve(entry.target);
            }
        });
    });

    document.querySelectorAll('.stats-card').forEach(card => {
        counterObserver.observe(card);
    });

    // Validación de formularios con feedback visual
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function(e) {
            const inputs = this.querySelectorAll('input[required], select[required]');
            let isValid = true;
            
            inputs.forEach(input => {
                if (!input.value.trim()) {
                    input.style.borderColor = 'var(--danger-color)';
                    input.classList.add('shake');
                    isValid = false;
                    
                    setTimeout(() => {
                        input.classList.remove('shake');
                    }, 500);
                } else {
                    input.style.borderColor = 'var(--success-color)';
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                this.classList.add('was-validated');
            }
        });
    });

    // Efecto shake para inputs inválidos
    const shakeCSS = `
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
        .shake {
            animation: shake 0.3s ease-in-out;
        }
    `;
    
    const styleSheet = document.createElement('style');
    styleSheet.innerText = shakeCSS;
    document.head.appendChild(styleSheet);

    // Tooltips personalizados
    document.querySelectorAll('[title]').forEach(element => {
        element.addEventListener('mouseenter', function(e) {
            const tooltip = document.createElement('div');
            tooltip.className = 'custom-tooltip';
            tooltip.textContent = this.title;
            document.body.appendChild(tooltip);
            
            const rect = this.getBoundingClientRect();
            tooltip.style.left = (rect.left + rect.width / 2 - tooltip.offsetWidth / 2) + 'px';
            tooltip.style.top = (rect.top - tooltip.offsetHeight - 10) + 'px';
        });
        
        element.addEventListener('mouseleave', function() {
            const tooltip = document.querySelector('.custom-tooltip');
            if (tooltip) tooltip.remove();
        });
    });

    // Actualizar estados de préstamos automáticamente
    setInterval(() => {
        fetch('actualizar_estados.php')
            .then(response => response.json())
            .then(data => {
                if (data.actualizados > 0) {
                    showNotification(`${data.actualizados} préstamos actualizados`, 'info');
                }
            })
            .catch(error => console.error('Error:', error));
    }, 300000); // Cada 5 minutos

    // Sistema de notificaciones
    function showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `alert alert-${type} notification`;
        notification.textContent = message;
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 300px;
            animation: slideInRight 0.5s ease-out;
        `;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.remove();
        }, 5000);
    }

    // Prevenir envíos dobles de formularios
    document.querySelectorAll('form').forEach(form => {
        let submitted = false;
        form.addEventListener('submit', function(e) {
            if (submitted) {
                e.preventDefault();
                return;
            }
            submitted = true;
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';
            }
        });
    });
});

// Funciones globales
function confirmarAccion(mensaje = '¿Está seguro de realizar esta acción?') {
    return confirm(mensaje);
}

function mostrarCargando() {
    const loader = document.createElement('div');
    loader.className = 'spinner';
    loader.style.cssText = `
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        z-index: 9999;
    `;
    document.body.appendChild(loader);
    return loader;
}

function ocultarCargando(loader) {
    if (loader) loader.remove();
}