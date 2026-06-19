/**
 * Airplane Animation JavaScript
 * Tạo hiệu ứng chuyển động cho máy bay và bướm
 */

document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM đã sẵn sàng, bắt đầu khởi tạo máy bay');
    
    // Khởi tạo máy bay
    initAirplane();
    
    // Khởi tạo bướm
    initButterfly();
    
    // Thêm sự kiện scroll để tạo hiệu ứng parallax
    window.addEventListener('scroll', function() {
        animateOnScroll();
    });
    
    // Thêm hiệu ứng âm thanh máy bay
    createAirplaneSound();
});

/**
 * Khởi tạo máy bay và thêm vào trang
 */
function initAirplane() {
    console.log('Bắt đầu khởi tạo máy bay');
    
    // Tạo container cho máy bay
    const airplaneContainer = document.createElement('div');
    airplaneContainer.className = 'airplane-container';
    
    // Tạo máy bay sử dụng SVG
    const airplane = document.createElement('div');
    airplane.className = 'airplane';
    
    // Tạo máy bay dự phòng ngay lập tức thay vì đợi tải SVG
    createFallbackAirplane(airplane);
    
    // Tạo khói sau máy bay
    const cloudTrail = document.createElement('div');
    cloudTrail.className = 'cloud-trail';
    
    // Thêm 4 đám mây nhỏ
    for (let i = 0; i < 4; i++) {
        const cloudPuff = document.createElement('div');
        cloudPuff.className = 'cloud-puff';
        cloudTrail.appendChild(cloudPuff);
    }
    
    // Thêm các phần vào máy bay
    airplane.appendChild(cloudTrail);
    
    // Thêm máy bay vào container
    airplaneContainer.appendChild(airplane);
    
    // Thêm máy bay vào trang
    document.querySelector('.hero').appendChild(airplaneContainer);
    console.log('Đã thêm máy bay vào trang');
    
    // Thêm sự kiện hover cho máy bay
    airplaneContainer.addEventListener('mouseenter', function() {
        // Thay đổi animation khi hover
        this.style.animationPlayState = 'paused';
        
        // Hiệu ứng rung nhẹ khi hover
        airplane.style.animation = 'shake 0.5s ease infinite';
        
        // Tăng âm lượng tiếng máy bay khi hover
        const airplaneSound = document.getElementById('airplane-sound');
        if (airplaneSound) {
            airplaneSound.volume = 0.3;
        }
    });
    
    airplaneContainer.addEventListener('mouseleave', function() {
        // Khôi phục animation khi không hover
        this.style.animationPlayState = 'running';
        airplane.style.animation = '';
        
        // Giảm âm lượng tiếng máy bay khi không hover
        const airplaneSound = document.getElementById('airplane-sound');
        if (airplaneSound) {
            airplaneSound.volume = 0.1;
        }
    });
    
    // Bắt đầu animation
    startAirplaneAnimation();
    
    // Thêm hiệu ứng 3D khi di chuyển chuột
    document.addEventListener('mousemove', function(e) {
        const mouseX = e.clientX / window.innerWidth - 0.5;
        const mouseY = e.clientY / window.innerHeight - 0.5;
        
        if (airplaneContainer) {
            airplaneContainer.style.transform = `translate(-50%, -50%) scale(${getAirplaneScale(airplaneContainer)}) rotateY(${mouseX * 10}deg) rotateX(${-mouseY * 10}deg)`;
        }
    });
}

/**
 * Tạo máy bay dự phòng trong trường hợp không tải được SVG
 */
function createFallbackAirplane(airplane) {
    console.log('Tạo máy bay dự phòng');
    // Tạo các phần của máy bay
    const airplaneBody = document.createElement('div');
    airplaneBody.className = 'airplane-body';
    
    const airplaneWing = document.createElement('div');
    airplaneWing.className = 'airplane-wing';
    
    const airplaneTail = document.createElement('div');
    airplaneTail.className = 'airplane-tail';
    
    const airplanePropeller = document.createElement('div');
    airplanePropeller.className = 'airplane-propeller';
    
    const airplaneShadow = document.createElement('div');
    airplaneShadow.className = 'airplane-shadow';
    
    // Tạo cửa sổ máy bay
    const airplaneWindows = document.createElement('div');
    airplaneWindows.className = 'airplane-windows';
    
    // Thêm 5 cửa sổ nhỏ
    for (let i = 0; i < 5; i++) {
        const window = document.createElement('div');
        window.className = 'window';
        airplaneWindows.appendChild(window);
    }
    
    // Thêm các phần vào máy bay
    airplane.appendChild(airplaneBody);
    airplane.appendChild(airplaneWing);
    airplane.appendChild(airplaneTail);
    airplane.appendChild(airplanePropeller);
    airplane.appendChild(airplaneShadow);
    airplane.appendChild(airplaneWindows);
}

/**
 * Lấy tỷ lệ hiện tại của máy bay từ animation
 */
function getAirplaneScale(element) {
    const style = window.getComputedStyle(element);
    const matrix = new DOMMatrix(style.transform);
    return Math.max(0.1, matrix.m11); // m11 là thành phần scale X trong ma trận biến đổi
}

/**
 * Tạo âm thanh máy bay
 */
function createAirplaneSound() {
    try {
        // Tạo phần tử âm thanh
        const audioElement = document.createElement('audio');
        audioElement.id = 'airplane-sound';
        audioElement.loop = true;
        audioElement.volume = 0.1; // Âm lượng nhỏ
        
        // Tạo âm thanh máy bay sử dụng Web Audio API
        const audioContext = new (window.AudioContext || window.webkitAudioContext)();
        
        // Oscillator cho tiếng động cơ
        const engineOscillator = audioContext.createOscillator();
        engineOscillator.type = 'sawtooth';
        engineOscillator.frequency.setValueAtTime(100, audioContext.currentTime);
        
        // Noise cho tiếng gió
        const windNoiseBuffer = createNoiseBuffer(audioContext);
        const windNoise = audioContext.createBufferSource();
        windNoise.buffer = windNoiseBuffer;
        windNoise.loop = true;
        
        // Bộ lọc cho tiếng gió
        const windFilter = audioContext.createBiquadFilter();
        windFilter.type = 'lowpass';
        windFilter.frequency.value = 800;
        
        // Gain nodes để điều chỉnh âm lượng
        const engineGain = audioContext.createGain();
        engineGain.gain.value = 0.15;
        
        const windGain = audioContext.createGain();
        windGain.gain.value = 0.1;
        
        const masterGain = audioContext.createGain();
        masterGain.gain.value = 0.1;
        
        // Kết nối các nodes
        engineOscillator.connect(engineGain);
        windNoise.connect(windFilter);
        windFilter.connect(windGain);
        
        engineGain.connect(masterGain);
        windGain.connect(masterGain);
        
        // Kết nối với đầu ra
        const mediaStreamDestination = audioContext.createMediaStreamDestination();
        masterGain.connect(mediaStreamDestination);
        
        // Tạo MediaStream và kết nối với audio element
        audioElement.srcObject = mediaStreamDestination.stream;
        
        // Bắt đầu các oscillators
        engineOscillator.start();
        windNoise.start();
        
        // Thêm vào trang
        document.body.appendChild(audioElement);
        
        // Phát âm thanh khi người dùng tương tác với trang
        document.addEventListener('click', function() {
            audioElement.play().catch(e => console.log('Không thể phát âm thanh:', e));
        }, { once: true });
    } catch (error) {
        console.error('Lỗi khi tạo âm thanh:', error);
    }
}

/**
 * Tạo buffer tiếng ồn cho âm thanh gió
 */
function createNoiseBuffer(audioContext) {
    const bufferSize = audioContext.sampleRate * 2; // 2 giây
    const buffer = audioContext.createBuffer(1, bufferSize, audioContext.sampleRate);
    const data = buffer.getChannelData(0);
    
    for (let i = 0; i < bufferSize; i++) {
        data[i] = Math.random() * 2 - 1;
    }
    
    return buffer;
}

/**
 * Khởi tạo bướm và thêm vào trang
 */
function initButterfly() {
    // Tạo bướm
    const butterfly = document.createElement('div');
    butterfly.className = 'butterfly';
    
    // Tạo cánh bướm
    const leftWing = document.createElement('div');
    leftWing.className = 'butterfly-wing left';
    
    const rightWing = document.createElement('div');
    rightWing.className = 'butterfly-wing right';
    
    // Tạo thân bướm
    const butterflyBody = document.createElement('div');
    butterflyBody.className = 'butterfly-body';
    
    // Thêm các phần vào bướm
    butterfly.appendChild(leftWing);
    butterfly.appendChild(rightWing);
    butterfly.appendChild(butterflyBody);
    
    // Thêm bướm vào trang
    document.querySelector('.farm-illustration').appendChild(butterfly);
}

/**
 * Bắt đầu animation cho máy bay
 */
function startAirplaneAnimation() {
    // Tạo một máy bay mới mỗi 8 giây (phù hợp với thời gian animation)
    setInterval(function() {
        const airplaneContainer = document.querySelector('.airplane-container');
        
        // Clone máy bay hiện tại
        const newAirplane = airplaneContainer.cloneNode(true);
        
        // Thêm máy bay mới vào trang
        document.querySelector('.hero').appendChild(newAirplane);
        
        // Xóa máy bay cũ sau khi animation kết thúc
        setTimeout(function() {
            airplaneContainer.remove();
        }, 8000); // Thời gian của animation flyTowardViewer
    }, 8000); // Tạo máy bay mới mỗi 8 giây
}

/**
 * Tạo hiệu ứng parallax khi cuộn trang
 */
function animateOnScroll() {
    const scrollY = window.scrollY;
    
    // Hiệu ứng parallax cho máy bay
    const airplaneContainer = document.querySelector('.airplane-container');
    if (airplaneContainer) {
        // Thay đổi tốc độ animation dựa trên vị trí cuộn
        const speedFactor = 1 + (scrollY / 1000);
        airplaneContainer.style.animationDuration = `${8 / speedFactor}s`;
    }
    
    // Hiệu ứng parallax cho bướm
    const butterfly = document.querySelector('.butterfly');
    if (butterfly) {
        butterfly.style.transform = `translateY(${scrollY * -0.03}px)`;
    }
}

/**
 * Thêm hiệu ứng khi click vào máy bay
 */
document.addEventListener('click', function(event) {
    const airplane = event.target.closest('.airplane');
    if (airplane) {
        // Tạo hiệu ứng nổ nhỏ
        createExplosionEffect(airplane);
        
        // Thay đổi màu máy bay
        changePlaneColor(airplane);
        
        // Thêm hiệu ứng âm thanh
        playSound();
        
        // Tăng tốc độ máy bay
        const container = airplane.parentElement;
        const currentDuration = parseFloat(getComputedStyle(container).animationDuration);
        container.style.animationDuration = `${currentDuration * 0.8}s`;
    }
});

/**
 * Thay đổi màu máy bay SVG
 */
function changePlaneColor(airplane) {
    // Tìm các phần tử SVG bên trong máy bay
    const svgElement = airplane.querySelector('svg');
    if (svgElement) {
        console.log('Thay đổi màu cho SVG máy bay');
        // Tạo màu ngẫu nhiên
        const randomColor = getRandomBrightColor();
        
        // Tìm path chính của máy bay
        const paths = svgElement.querySelectorAll('path');
        if (paths && paths.length > 0) {
            console.log(`Thay đổi màu cho ${paths.length} path`);
            // Thay đổi màu cho tất cả các path
            paths.forEach(path => {
                path.setAttribute('fill', randomColor);
            });
        }
    } else {
        console.log('Không tìm thấy SVG, thay đổi màu cho máy bay CSS');
        // Nếu không có SVG, thay đổi màu cho các phần tử CSS
        const airplaneBody = airplane.querySelector('.airplane-body');
        const airplaneWing = airplane.querySelector('.airplane-wing');
        const airplaneTail = airplane.querySelector('.airplane-tail');
        
        if (airplaneBody && airplaneWing && airplaneTail) {
            // Màu ngẫu nhiên đẹp hơn
            const randomColor = getRandomBrightColor();
            
            // Áp dụng gradient màu mới
            airplaneBody.style.background = `linear-gradient(to bottom, ${randomColor}, ${adjustBrightness(randomColor, -30)})`;
            airplaneWing.style.background = `linear-gradient(to bottom, ${randomColor}, ${adjustBrightness(randomColor, -30)})`;
            airplaneTail.style.background = `linear-gradient(to bottom, ${randomColor}, ${adjustBrightness(randomColor, -30)})`;
        }
    }
}

/**
 * Tạo hiệu ứng nổ nhỏ
 */
function createExplosionEffect(element) {
    // Tạo hiệu ứng nổ
    const explosion = document.createElement('div');
    explosion.style.position = 'absolute';
    explosion.style.width = '60px';
    explosion.style.height = '60px';
    explosion.style.borderRadius = '50%';
    explosion.style.background = 'radial-gradient(circle, rgba(255,255,255,1) 0%, rgba(255,255,0,0.8) 30%, rgba(255,165,0,0.6) 70%, rgba(255,0,0,0) 100%)';
    explosion.style.transform = 'translate(-50%, -50%)';
    explosion.style.top = '50%';
    explosion.style.left = '50%';
    explosion.style.zIndex = '100';
    explosion.style.opacity = '1';
    explosion.style.transition = 'all 0.5s ease-out';
    
    // Thêm vào phần tử
    element.appendChild(explosion);
    
    // Tạo các tia sáng
    for (let i = 0; i < 8; i++) {
        const ray = document.createElement('div');
        ray.style.position = 'absolute';
        ray.style.width = '2px';
        ray.style.height = '20px';
        ray.style.backgroundColor = '#FFFF00';
        ray.style.top = '50%';
        ray.style.left = '50%';
        ray.style.transformOrigin = 'bottom center';
        ray.style.transform = `rotate(${i * 45}deg) translateY(-30px)`;
        ray.style.opacity = '1';
        ray.style.transition = 'all 0.5s ease-out';
        
        explosion.appendChild(ray);
    }
    
    // Animation
    setTimeout(function() {
        explosion.style.width = '120px';
        explosion.style.height = '120px';
        explosion.style.opacity = '0';
        
        // Mở rộng các tia sáng
        const rays = explosion.querySelectorAll('div');
        rays.forEach(ray => {
            ray.style.height = '40px';
            ray.style.opacity = '0';
        });
    }, 10);
    
    // Xóa sau khi animation kết thúc
    setTimeout(function() {
        explosion.remove();
    }, 500);
}

/**
 * Tạo màu sáng ngẫu nhiên
 */
function getRandomBrightColor() {
    // Tạo màu HSL với độ sáng cao
    const hue = Math.floor(Math.random() * 360);
    const saturation = 70 + Math.floor(Math.random() * 30); // 70-100%
    const lightness = 50 + Math.floor(Math.random() * 20); // 50-70%
    
    return `hsl(${hue}, ${saturation}%, ${lightness}%)`;
}

/**
 * Điều chỉnh độ sáng của màu
 */
function adjustBrightness(color, percent) {
    // Trích xuất các giá trị HSL
    const match = color.match(/hsl\((\d+),\s*(\d+)%,\s*(\d+)%\)/);
    if (!match) return color;
    
    const h = parseInt(match[1]);
    const s = parseInt(match[2]);
    const l = Math.max(0, Math.min(100, parseInt(match[3]) + percent));
    
    return `hsl(${h}, ${s}%, ${l}%)`;
}

/**
 * Phát âm thanh khi click vào máy bay
 */
function playSound() {
    try {
        // Tạo âm thanh sử dụng Web Audio API
        const audioContext = new (window.AudioContext || window.webkitAudioContext)();
        
        // Tạo oscillator
        const oscillator = audioContext.createOscillator();
        const gainNode = audioContext.createGain();
        
        // Cấu hình âm thanh
        oscillator.type = 'sine';
        oscillator.frequency.setValueAtTime(440, audioContext.currentTime); // A4 note
        oscillator.frequency.exponentialRampToValueAtTime(880, audioContext.currentTime + 0.2); // Tăng lên A5
        
        gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
        gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.3);
        
        // Kết nối và phát âm thanh
        oscillator.connect(gainNode);
        gainNode.connect(audioContext.destination);
        
        oscillator.start();
        oscillator.stop(audioContext.currentTime + 0.3);
    } catch (error) {
        console.error('Lỗi khi phát âm thanh:', error);
    }
} 