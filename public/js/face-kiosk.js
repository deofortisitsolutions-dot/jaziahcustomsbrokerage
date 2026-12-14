(function () {
    const root = document.getElementById('attendance-kiosk');
    if (!root) return;

    const video = document.getElementById('kiosk-video');
    const startButton = document.getElementById('start-kiosk-camera');
    const verifyButton = document.getElementById('verify-attendance');
    const cameraMessage = document.getElementById('camera-message');
    const resultBox = document.getElementById('kiosk-result');
    const locationTitle = document.getElementById('location-title');
    const locationDetail = document.getElementById('location-detail');
    const locationIndicator = document.getElementById('location-indicator');
    let modelsLoaded = false;
    let locationReading = null;
    let challenge = root.dataset.challenge;
    const maximumLocationAccuracy = Number(root.dataset.maxLocationAccuracy) || 150;
    const serverOffset = Number(root.dataset.serverEpoch) - Date.now();

    function updateClock() {
        const current = new Date(Date.now() + serverOffset);
        document.getElementById('server-clock').textContent = current.toLocaleTimeString('en-PH', {hour: '2-digit', minute: '2-digit', second: '2-digit'});
        document.getElementById('server-date').textContent = current.toLocaleDateString('en-PH', {weekday: 'long', month: 'long', day: 'numeric', year: 'numeric'});
    }
    updateClock();
    setInterval(updateClock, 1000);

    function showResult(message, type, details) {
        resultBox.hidden = false;
        resultBox.className = 'kiosk-result ' + type;
        resultBox.replaceChildren();

        const heading = document.createElement('strong');
        heading.textContent = message;
        resultBox.appendChild(heading);

        if (details) {
            const detail = document.createElement('span');
            detail.textContent = details;
            resultBox.appendChild(detail);
        }
    }

    async function loadModels() {
        if (modelsLoaded) return;
        cameraMessage.textContent = 'Loading recognition models...';
        await Promise.all([
            faceapi.nets.tinyFaceDetector.loadFromUri(root.dataset.modelUrl),
            faceapi.nets.faceLandmark68TinyNet.loadFromUri(root.dataset.modelUrl),
            faceapi.nets.faceRecognitionNet.loadFromUri(root.dataset.modelUrl),
        ]);
        modelsLoaded = true;
    }

    function readLocation() {
        locationTitle.textContent = 'Checking location...';
        locationDetail.textContent = 'Requesting high-accuracy GPS (target ±' + Math.round(maximumLocationAccuracy) + 'm)';
        locationIndicator.classList.remove('ready');
        return new Promise(function (resolve, reject) {
            if (!navigator.geolocation) return reject(new Error('Geolocation is not supported on this device.'));

            let bestPosition = null;
            let watchId = null;
            let finished = false;
            const timeoutId = window.setTimeout(function () {
                if (bestPosition) finish(bestPosition);
                else fail(new Error('Unable to obtain a GPS reading. Check location permissions and try again.'));
            }, 12000);

            function finish(position) {
                if (finished) return;
                finished = true;
                window.clearTimeout(timeoutId);
                if (watchId !== null) navigator.geolocation.clearWatch(watchId);
                locationReading = {
                    latitude: position.coords.latitude,
                    longitude: position.coords.longitude,
                    accuracy: position.coords.accuracy,
                };
                locationTitle.textContent = 'Location ready';
                locationDetail.textContent = 'Best accuracy ±' + Math.round(position.coords.accuracy) + ' meters';
                if (position.coords.accuracy <= maximumLocationAccuracy) locationIndicator.classList.add('ready');
                resolve(locationReading);
            }

            function fail(error) {
                if (finished) return;
                finished = true;
                window.clearTimeout(timeoutId);
                if (watchId !== null) navigator.geolocation.clearWatch(watchId);
                locationTitle.textContent = 'Location unavailable';
                locationDetail.textContent = error.message;
                reject(error);
            }

            watchId = navigator.geolocation.watchPosition(function (position) {
                if (!bestPosition || position.coords.accuracy < bestPosition.coords.accuracy) {
                    bestPosition = position;
                    locationDetail.textContent = 'Best reading ±' + Math.round(position.coords.accuracy) + 'm; target ±' + Math.round(maximumLocationAccuracy) + 'm';
                }
                if (position.coords.accuracy <= maximumLocationAccuracy) finish(position);
            }, function (error) {
                if (bestPosition) finish(bestPosition);
                else fail(error);
            }, {enableHighAccuracy: true, timeout: 15000, maximumAge: 0});
        });
    }

    startButton.addEventListener('click', async function () {
        startButton.disabled = true;
        resultBox.hidden = true;
        try {
            if (!navigator.mediaDevices?.getUserMedia) throw new Error('Camera access requires localhost or an HTTPS connection.');
            await Promise.all([loadModels(), readLocation()]);
            const stream = await navigator.mediaDevices.getUserMedia({video: {facingMode: 'user', width: {ideal: 960}, height: {ideal: 720}}, audio: false});
            video.srcObject = stream;
            await video.play();
            cameraMessage.textContent = 'Camera ready';
            verifyButton.disabled = false;
            startButton.textContent = 'Camera Active';
        } catch (error) {
            startButton.disabled = false;
            showResult(error.message || 'Unable to start verification.', 'error');
        }
    });

    function distance(a, b) {
        return Math.hypot(a.x - b.x, a.y - b.y);
    }

    function eyeAspectRatio(eye) {
        return (distance(eye[1], eye[5]) + distance(eye[2], eye[4])) / (2 * distance(eye[0], eye[3]));
    }

    function horizontalHeadPose(landmarks) {
        const jaw = landmarks.getJawOutline();
        const nose = landmarks.getNose();
        const faceWidth = Math.max(1, jaw[16].x - jaw[0].x);
        const faceCenter = (jaw[0].x + jaw[16].x) / 2;
        return (nose[3].x - faceCenter) / faceWidth;
    }

    function median(values) {
        const sorted = [...values].sort((a, b) => a - b);
        const middle = Math.floor(sorted.length / 2);
        return sorted.length % 2 ? sorted[middle] : (sorted[middle - 1] + sorted[middle]) / 2;
    }

    async function captureLiveDescriptor() {
        const baselineSamples = [];
        const poseSamples = [];
        let openEyeBaseline = null;
        let headPoseBaseline = null;
        let closedFrames = 0;
        let reopenedFrames = 0;
        let closureConfirmed = false;
        let leftFrames = 0;
        let rightFrames = 0;
        let leftTurnSeen = false;
        let rightTurnSeen = false;
        let frontalFrames = 0;
        let failureReason = 'No clear face was detected.';
        const deadline = Date.now() + 30000;
        cameraMessage.textContent = 'Look straight at the camera';
        while (Date.now() < deadline) {
            const faces = await faceapi.detectAllFaces(video, new faceapi.TinyFaceDetectorOptions({inputSize: 320, scoreThreshold: 0.5}))
                .withFaceLandmarks(true).withFaceDescriptors();
            if (faces.length === 1) {
                const face = faces[0];
                if (face.detection.box.width < video.videoWidth * 0.2) {
                    cameraMessage.textContent = 'Move closer to the camera';
                    failureReason = 'Your face was too far from the camera.';
                } else {
                    const ratio = (eyeAspectRatio(face.landmarks.getLeftEye()) + eyeAspectRatio(face.landmarks.getRightEye())) / 2;
                    const headPose = horizontalHeadPose(face.landmarks);
                    if (!Number.isFinite(ratio) || !Number.isFinite(headPose) || ratio < 0.08 || ratio > 0.6) {
                        cameraMessage.textContent = 'Keep your full face inside the guide';
                        failureReason = 'Eye landmarks could not be read clearly.';
                    } else if (openEyeBaseline === null) {
                        baselineSamples.push(ratio);
                        poseSamples.push(headPose);
                        cameraMessage.textContent = 'Calibrating - look straight ahead';
                        if (baselineSamples.length >= 8) {
                            openEyeBaseline = median(baselineSamples);
                            headPoseBaseline = median(poseSamples);
                            cameraMessage.textContent = 'Blink once or slowly turn left and right';
                            failureReason = 'No complete blink or head-turn sequence was detected.';
                        }
                    } else {
                        const closedThreshold = Math.max(0.1, openEyeBaseline * 0.72);
                        const reopenedThreshold = Math.max(closedThreshold + 0.015, openEyeBaseline * 0.86);
                        const poseDelta = headPose - headPoseBaseline;

                        leftFrames = poseDelta < -0.045 ? leftFrames + 1 : 0;
                        rightFrames = poseDelta > 0.045 ? rightFrames + 1 : 0;
                        leftTurnSeen = leftTurnSeen || leftFrames >= 2;
                        rightTurnSeen = rightTurnSeen || rightFrames >= 2;

                        if (leftTurnSeen && rightTurnSeen) {
                            frontalFrames = Math.abs(poseDelta) < 0.03 ? frontalFrames + 1 : 0;
                            cameraMessage.textContent = 'Movement detected - face forward';
                            if (frontalFrames >= 2) {
                                return Array.from(face.descriptor);
                            }
                        } else if (leftTurnSeen || rightTurnSeen) {
                            cameraMessage.textContent = 'Good - slowly turn the other way';
                        }

                        if (!closureConfirmed) {
                            closedFrames = ratio < closedThreshold ? closedFrames + 1 : 0;
                            if (closedFrames >= 2) {
                                closureConfirmed = true;
                                cameraMessage.textContent = 'Blink detected - open your eyes';
                            } else if (!leftTurnSeen && !rightTurnSeen) {
                                cameraMessage.textContent = 'Blink once or slowly turn left and right';
                            }
                        } else {
                            reopenedFrames = ratio > reopenedThreshold ? reopenedFrames + 1 : 0;
                            if (reopenedFrames >= 2) {
                                return Array.from(face.descriptor);
                            }
                        }
                    }
                }
            } else if (faces.length > 1) {
                cameraMessage.textContent = 'Only one person may be visible';
                failureReason = 'More than one face was visible.';
            } else {
                cameraMessage.textContent = 'Center your face in the frame';
                failureReason = 'No clear face was detected.';
            }
            await new Promise(resolve => setTimeout(resolve, 80));
        }
        throw new Error('Liveness check timed out. ' + failureReason + ' Keep your face inside the guide and try again.');
    }

    verifyButton.addEventListener('click', async function () {
        verifyButton.disabled = true;
        resultBox.hidden = true;
        try {
            const currentLocation = await readLocation();
            const descriptor = await captureLiveDescriptor();
            cameraMessage.textContent = 'Verifying face and assigned location...';
            const response = await fetch(root.dataset.verifyUrl, {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content},
                body: JSON.stringify({descriptor, ...currentLocation, liveness_verified: true, challenge}),
            });
            const result = await response.json();
            if (!response.ok) throw new Error(Object.values(result.errors || {}).flat()[0] || result.message || 'Verification failed.');
            challenge = result.challenge;
            root.dataset.challenge = challenge;
            cameraMessage.textContent = result.action + ' complete';
            showResult(result.message, 'success', result.employee + ' (' + result.employee_no + ') | ' + result.server_time + ' | ' + result.location + ' (' + result.distance_meters + 'm)');
        } catch (error) {
            cameraMessage.textContent = 'Verification not recorded';
            showResult(error.message || 'Verification failed.', 'error');
        } finally {
            verifyButton.disabled = false;
        }
    });
})();
