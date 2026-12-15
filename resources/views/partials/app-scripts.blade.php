<script>
    window.currentAudioInstance = null;
    window.isSpeakingSentence = false;

    window.stopAllSpeech = function () {
        if (window.currentAudioInstance) {
            window.currentAudioInstance.pause();
            window.currentAudioInstance = null;
        }
        if ('speechSynthesis' in window) {
            window.speechSynthesis.cancel();
        }
        window.isSpeakingSentence = false;
    };

    window.speakEnglish = function (text, rate = 0.95, audioUrl = null) {
        window.stopAllSpeech();

        const fallbackToSpeech = function () {
            if (!('speechSynthesis' in window) || !text) return;
            const utterance = new SpeechSynthesisUtterance(text);
            utterance.lang = 'en-US';
            utterance.rate = rate;
            window.speechSynthesis.speak(utterance);
        };

        if (audioUrl) {
            try {
                const audio = new Audio(audioUrl);
                audio.playbackRate = rate;
                window.currentAudioInstance = audio;
                audio.play().catch(fallbackToSpeech);
                return;
            } catch (e) {
                fallbackToSpeech();
                return;
            }
        }

        fallbackToSpeech();
    };

    window.speakSentence = function (text, options = {}) {
        const {
            slow = false,
            audioUrl = null,
            onStateChange = null,
            onBoundary = null,
        } = options;

        if (window.isSpeakingSentence) {
            window.stopAllSpeech();
            if (typeof onStateChange === 'function') onStateChange(false);
            if (typeof onBoundary === 'function') onBoundary(-1, -1);
            return;
        }

        window.stopAllSpeech();
        const rate = slow ? 0.75 : 1.0;

        if (audioUrl) {
            try {
                const audio = new Audio(audioUrl);
                audio.playbackRate = rate;
                window.currentAudioInstance = audio;
                window.isSpeakingSentence = true;
                if (typeof onStateChange === 'function') onStateChange(true);
                audio.onended = audio.onerror = function () {
                    window.isSpeakingSentence = false;
                    if (typeof onStateChange === 'function') onStateChange(false);
                };
                audio.play().catch(function () {
                    window.isSpeakingSentence = false;
                    window.speakSentence(text, { ...options, audioUrl: null });
                });
                return;
            } catch (e) {}
        }

        if (!('speechSynthesis' in window) || !text) {
            if (typeof onStateChange === 'function') onStateChange(false);
            return;
        }

        const utterance = new SpeechSynthesisUtterance(text);
        utterance.lang = 'en-US';
        utterance.rate = rate;

        window.isSpeakingSentence = true;
        if (typeof onStateChange === 'function') onStateChange(true);

        utterance.onboundary = function (event) {
            if (typeof onBoundary === 'function' && typeof event.charIndex === 'number') {
                const len = typeof event.charLength === 'number' && event.charLength > 0 ? event.charLength : 1;
                onBoundary(event.charIndex, event.charIndex + len);
            }
        };

        const finish = function () {
            window.isSpeakingSentence = false;
            if (typeof onStateChange === 'function') onStateChange(false);
            if (typeof onBoundary === 'function') onBoundary(-1, -1);
        };

        utterance.onend = finish;
        utterance.onerror = finish;

        window.speechSynthesis.speak(utterance);
    };

    window.startSpeechRecognition = function (callbacks = {}) {
        const {
            onResult = null,
            onEnd = null,
            onUnsupported = null,
            onError = null,
        } = callbacks;

        const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (!SpeechRec) {
            if (typeof onUnsupported === 'function') onUnsupported();
            return null;
        }

        try {
            const recognition = new SpeechRec();
            recognition.lang = 'en-US';
            recognition.interimResults = false;
            recognition.maxAlternatives = 1;

            recognition.onresult = function (event) {
                const transcript = event.results?.[0]?.[0]?.transcript || '';
                if (typeof onResult === 'function') onResult(transcript);
            };
            recognition.onerror = function (event) {
                if (typeof onError === 'function') onError(event.error || 'recognition_error');
            };
            recognition.onend = function () {
                if (typeof onEnd === 'function') onEnd();
            };

            recognition.start();
            return recognition;
        } catch (e) {
            if (typeof onUnsupported === 'function') onUnsupported();
            return null;
        }
    };

    window.playFeedbackTone = function (isCorrect) {
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            const ctx = new AudioCtx();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.type = isCorrect ? 'triangle' : 'sawtooth';
            osc.frequency.setValueAtTime(isCorrect ? 523.25 : 220, ctx.currentTime);
            if (isCorrect) {
                osc.frequency.exponentialRampToValueAtTime(783.99, ctx.currentTime + 0.14);
            } else {
                osc.frequency.exponentialRampToValueAtTime(150, ctx.currentTime + 0.18);
            }
            gain.gain.setValueAtTime(0.08, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.25);
            osc.start();
            osc.stop(ctx.currentTime + 0.26);
        } catch (e) {}
    };

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js').catch(function () {});
        });
    }
</script>
@livewireScripts
