(function () {
    const root = document.getElementById('face-enrollment');
    if (!root) return;

    const video = document.getElementById('face-video');
    const startButton = document.getElementById('start-enrollment-camera');
    const captureButton = document.getElementById('capture-face-sample');
    const saveButton = document.getElementById('save-face-enrollment');
    const cameraState = document.getElementById('face-camera-state');
    const sampleState = document.getElementById('enrollment-samples');
    const errorBox = document.getElementById('enrollment-error');
    const samples = [];
    let modelsLoaded = false;

    function showError(message) {
        errorBox.textContent = message;
        errorBox.style.display = 'block';
    }

    async function loadModels() {
        if (modelsLoaded) return;
        cameraState.textContent = 'Loading recognition models...';
        await Promise.all([
            faceapi.nets.tinyFaceDetector.loadFromUri(root.dataset.modelUrl),
            faceapi.nets.faceLandmark68TinyNet.loadFromUri(root.dataset.modelUrl),
            faceapi.nets.faceRecognitionNet.loadFromUri(root.dataset.modelUrl),
        ]);
        modelsLoaded = true;
    }

    startButton.addEventListener('click', async function () {
        errorBox.style.display = 'none';
        try {
            if (!navigator.mediaDevices?.getUserMedia) throw new Error('Camera access requires localhost or an HTTPS connection.');
            await loadModels();
            const stream = await navigator.mediaDevices.getUserMedia({video: {facingMode: 'user', width: {ideal: 720}, height: {ideal: 540}}, audio: false});
            video.srcObject = stream;
            await video.play();
            cameraState.textContent = 'Camera ready';
            captureButton.disabled = false;
            startButton.disabled = true;
        } catch (error) {
            cameraState.textContent = 'Camera unavailable';
            showError(error.message || 'Unable to start the camera.');
        }
    });

    captureButton.addEventListener('click', async function () {
        errorBox.style.display = 'none';
        captureButton.disabled = true;
        cameraState.textContent = 'Checking face...';
        try {
            const results = await faceapi.detectAllFaces(video, new faceapi.TinyFaceDetectorOptions({inputSize: 320, scoreThreshold: 0.5}))
                .withFaceLandmarks(true).withFaceDescriptors();
            if (results.length !== 1) throw new Error(results.length ? 'Only one person may be visible.' : 'No clear face detected.');
            const box = results[0].detection.box;
            if (box.width < video.videoWidth * 0.22) throw new Error('Move closer to the camera.');
            samples.push(Array.from(results[0].descriptor));
            cameraState.textContent = 'Sample captured';
            sampleState.textContent = samples.length + ' of 3 face samples captured';
            if (samples.length >= 3) {
                captureButton.disabled = true;
                saveButton.disabled = false;
            } else {
                captureButton.disabled = false;
            }
        } catch (error) {
            cameraState.textContent = 'Try another sample';
            captureButton.disabled = false;
            showError(error.message || 'Unable to capture the face sample.');
        }
    });

    document.getElementById('capture-enrollment-location').addEventListener('click', function () {
        const state = document.getElementById('enrollment-location-state');
        state.textContent = 'Locating...';
        navigator.geolocation.getCurrentPosition(function (position) {
            document.getElementById('enrollment-latitude').value = position.coords.latitude.toFixed(7);
            document.getElementById('enrollment-longitude').value = position.coords.longitude.toFixed(7);
            state.textContent = 'Captured with ' + Math.round(position.coords.accuracy) + ' meter accuracy.';
        }, function (error) {
            state.textContent = error.message;
        }, {enableHighAccuracy: true, timeout: 15000, maximumAge: 0});
    });

    saveButton.addEventListener('click', async function () {
        errorBox.style.display = 'none';
        saveButton.disabled = true;
        const payload = {
            descriptors: samples,
            assigned_location_name: document.getElementById('enrollment-location-name').value,
            assigned_latitude: document.getElementById('enrollment-latitude').value,
            assigned_longitude: document.getElementById('enrollment-longitude').value,
            attendance_radius_meters: document.getElementById('enrollment-radius').value,
            shift_start: document.getElementById('enrollment-shift-start').value || null,
            shift_end: document.getElementById('enrollment-shift-end').value || null,
        };
        try {
            const response = await fetch(root.dataset.storeUrl, {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content},
                body: JSON.stringify(payload),
            });
            const result = await response.json();
            if (!response.ok) throw new Error(Object.values(result.errors || {}).flat()[0] || result.message || 'Enrollment failed.');
            window.location.assign(result.redirect);
        } catch (error) {
            saveButton.disabled = false;
            showError(error.message || 'Enrollment failed.');
        }
    });
})();
