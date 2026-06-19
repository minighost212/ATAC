// Các biến toàn cục
let inputImage = document.getElementById('inputImage');
let inputCanvas = document.getElementById('inputCanvas');
let outputCanvas = document.getElementById('outputCanvas');
let ageSlider = document.getElementById('ageSlider');
let ageValue = document.getElementById('ageValue');
let resultAge = document.getElementById('resultAge');
let processButton = document.getElementById('processButton');
let imageUpload = document.getElementById('imageUpload');
let loadingOverlay = document.querySelector('.loading-overlay');

let currentDetections = null;
let currentImage = null;

// Khởi tạo khi trang đã tải xong
document.addEventListener('DOMContentLoaded', async () => {
    // Tải các models cần thiết
    await loadModels();
    
    // Thêm các event listeners
    imageUpload.addEventListener('change', handleImageUpload);
    ageSlider.addEventListener('input', updateAgeValue);
    processButton.addEventListener('click', processImage);
});

// Tải các models face-api.js
async function loadModels() {
    try {
        // Sử dụng URL công khai từ GitHub để tải mô hình
        const MODEL_URL = 'https://raw.githubusercontent.com/justadudewhohacks/face-api.js/master/weights';
        
        // Hiển thị trạng thái tải
        console.log('Đang tải mô hình nhận diện khuôn mặt...');
        await faceapi.loadTinyFaceDetectorModel(MODEL_URL);
        console.log('Đã tải xong mô hình nhận diện khuôn mặt');
        
        console.log('Đang tải mô hình nhận diện đặc điểm khuôn mặt...');
        await faceapi.loadFaceLandmarkModel(MODEL_URL);
        console.log('Đã tải xong mô hình nhận diện đặc điểm khuôn mặt');
        
        console.log('Đang tải mô hình nhận diện cảm xúc...');
        await faceapi.loadFaceExpressionModel(MODEL_URL);
        console.log('Đã tải xong mô hình nhận diện cảm xúc');
        
        console.log('Đang tải mô hình nhận diện tuổi và giới tính...');
        await faceapi.loadAgeGenderModel(MODEL_URL);
        console.log('Đã tải xong mô hình nhận diện tuổi và giới tính');
        
        console.log('Đã tải xong tất cả các mô hình');
    } catch (error) {
        console.error('Lỗi khi tải models:', error);
        alert('Không thể tải các mô hình AI. Vui lòng kiểm tra console để biết thêm chi tiết và đảm bảo bạn đã kết nối internet.');
    }
}

// Xử lý khi người dùng tải ảnh lên
function handleImageUpload(event) {
    const file = event.target.files[0];
    
    if (file) {
        // Tạo URL cho ảnh đã tải lên
        const imageUrl = URL.createObjectURL(file);
        inputImage.src = imageUrl;
        
        // Hiển thị ảnh lên canvas gốc
        inputImage.onload = () => {
            // Đặt kích thước canvas phù hợp với ảnh
            const aspectRatio = inputImage.width / inputImage.height;
            const maxWidth = 400;
            const width = Math.min(inputImage.width, maxWidth);
            const height = width / aspectRatio;
            
            inputCanvas.width = width;
            inputCanvas.height = height;
            outputCanvas.width = width;
            outputCanvas.height = height;
            
            // Vẽ ảnh lên canvas gốc
            const ctx = inputCanvas.getContext('2d');
            ctx.drawImage(inputImage, 0, 0, width, height);
            
            // Lưu lại ảnh hiện tại
            currentImage = {
                element: inputImage,
                width: width,
                height: height
            };
            
            // Kích hoạt nút xử lý
            processButton.disabled = false;
            
            // Phát hiện khuôn mặt
            detectFace();
        };
    }
}

// Phát hiện khuôn mặt trong ảnh
async function detectFace() {
    try {
        // Hiện overlay loading
        loadingOverlay.style.display = 'flex';
        
        // Phát hiện khuôn mặt sử dụng face-api.js
        const detections = await faceapi.detectAllFaces(inputCanvas, new faceapi.TinyFaceDetectorOptions())
            .withFaceLandmarks()
            .withFaceExpressions()
            .withAgeAndGender();
        
        // Lưu kết quả phát hiện
        currentDetections = detections;
        
        // Hiển thị phát hiện trên canvas gốc
        const ctx = inputCanvas.getContext('2d');
        ctx.clearRect(0, 0, inputCanvas.width, inputCanvas.height);
        ctx.drawImage(inputImage, 0, 0, inputCanvas.width, inputCanvas.height);
        
        // Vẽ khung và landmarks
        faceapi.draw.drawDetections(inputCanvas, detections);
        faceapi.draw.drawFaceLandmarks(inputCanvas, detections);
        
        // Ẩn overlay loading
        loadingOverlay.style.display = 'none';
        
        if (detections.length === 0) {
            alert('Không phát hiện khuôn mặt trong ảnh. Vui lòng thử ảnh khác.');
            processButton.disabled = true;
        }
    } catch (error) {
        console.error('Lỗi khi phát hiện khuôn mặt:', error);
        loadingOverlay.style.display = 'none';
        alert('Đã xảy ra lỗi khi phát hiện khuôn mặt. Vui lòng thử lại.');
    }
}

// Cập nhật giá trị tuổi trên giao diện
function updateAgeValue() {
    ageValue.textContent = ageSlider.value;
    resultAge.textContent = ageSlider.value;
}

// Xử lý ảnh để mô phỏng tuổi
async function processImage() {
    if (!currentDetections || currentDetections.length === 0) {
        alert('Không có khuôn mặt được phát hiện. Vui lòng tải ảnh mới lên.');
        return;
    }
    
    try {
        // Hiện overlay loading
        loadingOverlay.style.display = 'flex';
        
        // Lấy tuổi từ thanh trượt
        const targetAge = parseInt(ageSlider.value);
        
        // Xử lý mô phỏng tuổi cho từng khuôn mặt
        await simulateAging(targetAge);
        
        // Ẩn overlay loading
        loadingOverlay.style.display = 'none';
    } catch (error) {
        console.error('Lỗi khi xử lý ảnh:', error);
        loadingOverlay.style.display = 'none';
        alert('Đã xảy ra lỗi khi xử lý ảnh. Vui lòng thử lại.');
    }
}

// Mô phỏng tuổi
async function simulateAging(targetAge) {
    if (!currentDetections || !currentImage) return;
    
    // Lấy khuôn mặt đầu tiên được phát hiện
    const detection = currentDetections[0];
    
    // Lấy tuổi ước tính hiện tại từ face-api
    const estimatedAge = Math.round(detection.age);
    
    // Tính toán sự thay đổi tuổi
    const ageDifference = targetAge - estimatedAge;
    
    // Lấy context của canvas đầu ra
    const ctx = outputCanvas.getContext('2d');
    
    // Xóa canvas
    ctx.clearRect(0, 0, outputCanvas.width, outputCanvas.height);
    
    // Vẽ ảnh gốc lên canvas đầu ra
    ctx.drawImage(currentImage.element, 0, 0, outputCanvas.width, outputCanvas.height);
    
    // Lấy vị trí khuôn mặt
    const { box } = detection.detection;
    
    // Áp dụng các hiệu ứng mô phỏng tuổi
    applyAgingEffects(ctx, box, ageDifference, detection.landmarks);
    
    // Hiển thị thông tin tuổi
    ctx.font = '16px Arial';
    ctx.fillStyle = 'white';
    ctx.strokeStyle = 'black';
    ctx.lineWidth = 2;
    ctx.strokeText(`Tuổi mô phỏng: ${targetAge}`, 10, 30);
    ctx.fillText(`Tuổi mô phỏng: ${targetAge}`, 10, 30);
}

// Áp dụng các hiệu ứng mô phỏng tuổi
function applyAgingEffects(ctx, faceBox, ageDifference, landmarks) {
    // Lấy tọa độ của khuôn mặt
    const { x, y, width, height } = faceBox;
    
    // Vùng chứa khuôn mặt
    const faceRegion = ctx.getImageData(x, y, width, height);
    const faceData = faceRegion.data;
    
    // Lấy các điểm đặc trưng của khuôn mặt
    const positions = landmarks.positions;
    
    if (ageDifference > 0) {
        // Nếu mô phỏng tuổi lớn hơn
        
        // 1. Thêm nếp nhăn dựa trên mức độ thay đổi tuổi
        addWrinkles(ctx, positions, ageDifference);
        
        // 2. Làm mờ và điều chỉnh màu sắc da
        for (let i = 0; i < faceData.length; i += 4) {
            // Điều chỉnh độ sáng và độ tương phản
            const factor = 0.95 - (ageDifference * 0.005);
            faceData[i] = faceData[i] * factor; // R
            faceData[i + 1] = faceData[i + 1] * factor; // G
            faceData[i + 2] = faceData[i + 2] * factor; // B
        }
        
        // 3. Thay đổi màu tóc (nếu có thể phát hiện vùng tóc)
        if (ageDifference > 20) {
            grayHairEffect(ctx, positions, ageDifference);
        }
    } else if (ageDifference < 0) {
        // Nếu mô phỏng tuổi trẻ hơn
        
        // 1. Làm mịn da
        for (let i = 0; i < faceData.length; i += 4) {
            // Làm sáng và tăng độ mịn
            const factor = 1.05 + (Math.abs(ageDifference) * 0.003);
            faceData[i] = Math.min(255, faceData[i] * factor); // R
            faceData[i + 1] = Math.min(255, faceData[i + 1] * factor); // G
            faceData[i + 2] = Math.min(255, faceData[i + 2] * factor); // B
        }
    }
    
    // Cập nhật lại vùng khuôn mặt
    ctx.putImageData(faceRegion, x, y);
}

// Thêm nếp nhăn
function addWrinkles(ctx, positions, ageDifference) {
    // Chỉ thêm nếp nhăn nếu sự thay đổi tuổi đủ lớn
    if (ageDifference < 10) return;
    
    // Nếp nhăn ngang trán
    const intensity = Math.min(0.7, ageDifference * 0.02);
    ctx.strokeStyle = `rgba(0, 0, 0, ${intensity})`;
    ctx.lineWidth = 1;
    
    // Nếp nhăn trán
    const foreheadY = positions[24].y - (positions[24].y - positions[19].y) * 0.5;
    const foreheadWidth = positions[26].x - positions[17].x;
    
    for (let i = 0; i < 3; i++) {
        const y = foreheadY - i * 5;
        ctx.beginPath();
        ctx.moveTo(positions[17].x, y);
        ctx.bezierCurveTo(
            positions[17].x + foreheadWidth * 0.3, y - 2 + Math.random() * 4,
            positions[17].x + foreheadWidth * 0.7, y - 2 + Math.random() * 4,
            positions[26].x, y
        );
        ctx.stroke();
    }
    
    // Nếp nhăn quanh mắt (chân chim)
    if (ageDifference > 15) {
        // Mắt phải
        const rightEyeCorner = positions[45];
        for (let i = 0; i < 3; i++) {
            ctx.beginPath();
            ctx.moveTo(rightEyeCorner.x, rightEyeCorner.y);
            ctx.lineTo(rightEyeCorner.x + 10 + i * 5, rightEyeCorner.y - 5 - i * 2);
            ctx.stroke();
        }
        
        // Mắt trái
        const leftEyeCorner = positions[36];
        for (let i = 0; i < 3; i++) {
            ctx.beginPath();
            ctx.moveTo(leftEyeCorner.x, leftEyeCorner.y);
            ctx.lineTo(leftEyeCorner.x - 10 - i * 5, leftEyeCorner.y - 5 - i * 2);
            ctx.stroke();
        }
    }
    
    // Nếp nhăn quanh miệng (khóe miệng)
    if (ageDifference > 20) {
        // Khóe miệng phải
        const rightMouthCorner = positions[54];
        ctx.beginPath();
        ctx.moveTo(rightMouthCorner.x, rightMouthCorner.y);
        ctx.quadraticCurveTo(
            rightMouthCorner.x + 5, rightMouthCorner.y + 10,
            rightMouthCorner.x + 10, rightMouthCorner.y + 20
        );
        ctx.stroke();
        
        // Khóe miệng trái
        const leftMouthCorner = positions[48];
        ctx.beginPath();
        ctx.moveTo(leftMouthCorner.x, leftMouthCorner.y);
        ctx.quadraticCurveTo(
            leftMouthCorner.x - 5, leftMouthCorner.y + 10,
            leftMouthCorner.x - 10, leftMouthCorner.y + 20
        );
        ctx.stroke();
    }
}

// Hiệu ứng tóc bạc
function grayHairEffect(ctx, positions, ageDifference) {
    // Xác định vùng có thể là tóc (phần trên đầu)
    const topHead = Math.min(positions[0].y, positions[19].y) - 20;
    const leftHead = Math.min(positions[0].x, positions[17].x) - 10;
    const rightHead = Math.max(positions[16].x, positions[26].x) + 10;
    
    // Vùng có thể chứa tóc
    const hairRegion = ctx.getImageData(leftHead, 0, rightHead - leftHead, topHead);
    const hairData = hairRegion.data;
    
    // Mức độ bạc tóc dựa trên sự thay đổi tuổi
    const grayFactor = Math.min(0.8, (ageDifference - 20) * 0.02);
    
    // Lặp qua từng pixel và điều chỉnh để tạo hiệu ứng tóc bạc
    for (let i = 0; i < hairData.length; i += 4) {
        // Xác định pixel tối (có thể là tóc)
        const isHair = (hairData[i] + hairData[i + 1] + hairData[i + 2]) / 3 < 100;
        
        if (isHair) {
            // Tính giá trị mới làm cho tóc bạc hơn
            const grayValue = (hairData[i] + hairData[i + 1] + hairData[i + 2]) / 3;
            const newValue = grayValue + (200 - grayValue) * grayFactor;
            
            // Áp dụng màu xám bạc
            hairData[i] = newValue; // R
            hairData[i + 1] = newValue; // G
            hairData[i + 2] = newValue; // B
        }
    }
    
    // Cập nhật lại vùng tóc
    ctx.putImageData(hairRegion, leftHead, 0);
} 