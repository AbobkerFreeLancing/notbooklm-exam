<script>
    window.currentAudioInstance = null;

    window.speakEnglish = function (text, rate = 0.95, audioUrl = null) {
        if (window.currentAudioInstance) {
            window.currentAudioInstance.pause();
            window.currentAudioInstance = null;
        }

        const fallbackToSpeech = function () {
            if (!('speechSynthesis' in window) || !text) return;
            window.speechSynthesis.cancel();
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
