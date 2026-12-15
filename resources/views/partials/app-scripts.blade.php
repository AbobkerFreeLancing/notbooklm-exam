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

    window.notifySpeechUnavailable = function (message) {
        window.dispatchEvent(new CustomEvent('speech-notice', {
            detail: {
                message: message || 'النطق الصوتي التلقائي غير مدعوم على هذا الجهاز، يمكنك المتابعة بالقراءة والتدريب.'
            }
        }));
    };

    window.pickEnglishVoice = function () {
        try {
            if (!('speechSynthesis' in window) || typeof window.speechSynthesis.getVoices !== 'function') {
                return null;
            }
            const voices = window.speechSynthesis.getVoices() || [];
            return voices.find((v) => v.lang && v.lang.toLowerCase().startsWith('en-us'))
                || voices.find((v) => v.lang && v.lang.toLowerCase().startsWith('en'))
                || null;
        } catch (e) {
            return null;
        }
    };

    window.speakEnglish = function (text, rate = 0.95, audioUrl = null) {
        window.stopAllSpeech();

        const fallbackToSpeech = function () {
            if (!text) return;
            if (!('speechSynthesis' in window) || typeof SpeechSynthesisUtterance === 'undefined') {
                window.notifySpeechUnavailable();
                return;
            }
            try {
                const utterance = new SpeechSynthesisUtterance(text);
                utterance.lang = 'en-US';
                utterance.rate = rate;
                const voice = window.pickEnglishVoice();
                if (voice) {
                    utterance.voice = voice;
                }
                utterance.onerror = function () {
                    window.notifySpeechUnavailable();
                };
                if (typeof window.speechSynthesis.resume === 'function') {
                    window.speechSynthesis.resume();
                }
                window.speechSynthesis.speak(utterance);
            } catch (e) {
                window.notifySpeechUnavailable();
            }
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

        if (!('speechSynthesis' in window) || typeof SpeechSynthesisUtterance === 'undefined' || !text) {
            if (typeof onStateChange === 'function') onStateChange(false);
            if (text) window.notifySpeechUnavailable();
            return;
        }

        try {
            const utterance = new SpeechSynthesisUtterance(text);
            utterance.lang = 'en-US';
            utterance.rate = rate;
            const voice = window.pickEnglishVoice();
            if (voice) {
                utterance.voice = voice;
            }

            window.isSpeakingSentence = true;
            if (typeof onStateChange === 'function') onStateChange(true);

            utterance.onboundary = function (event) {
                if (typeof onBoundary === 'function' && typeof event.charIndex === 'number') {
                    const len = typeof event.charLength === 'number' && event.charLength > 0 ? event.charLength : 1;
                    onBoundary(event.charIndex, event.charIndex + len);
                }
            };

            const finish = function (hadError = false) {
                window.isSpeakingSentence = false;
                if (typeof onStateChange === 'function') onStateChange(false);
                if (typeof onBoundary === 'function') onBoundary(-1, -1);
                if (hadError) window.notifySpeechUnavailable();
            };

            utterance.onend = () => finish(false);
            utterance.onerror = () => finish(true);

            if (typeof window.speechSynthesis.resume === 'function') {
                window.speechSynthesis.resume();
            }
            window.speechSynthesis.speak(utterance);
        } catch (e) {
            window.isSpeakingSentence = false;
            if (typeof onStateChange === 'function') onStateChange(false);
            window.notifySpeechUnavailable();
        }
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

    window.normalizeQuizText = function (text) {
        if (typeof text !== 'string') return '';
        return text
            .replace(/\p{Mn}+/gu, '')
            .replace(/\p{P}+/gu, ' ')
            .trim()
            .replace(/\s+/gu, ' ')
            .toLowerCase();
    };

    window.computeSimilarPercent = function (first, second) {
        const a = window.normalizeQuizText(first);
        const b = window.normalizeQuizText(second);
        if (!a || !b) return 0;
        if (a === b) return 100;

        const maxLen = Math.max(a.length, b.length);
        const dp = Array.from({ length: a.length + 1 }, (_, i) => [i]);
        for (let j = 1; j <= b.length; j++) dp[0][j] = j;

        for (let i = 1; i <= a.length; i++) {
            for (let j = 1; j <= b.length; j++) {
                const cost = a[i - 1] === b[j - 1] ? 0 : 1;
                dp[i][j] = Math.min(dp[i - 1][j] + 1, dp[i][j - 1] + 1, dp[i - 1][j - 1] + cost);
            }
        }

        return Math.max(0, Math.min(100, Math.round(((maxLen - dp[a.length][b.length]) / maxLen) * 100)));
    };

    window.createLessonClientEngine = function (config) {
        return {
            questions: Array.isArray(config.questions) ? config.questions : [],
            wordGlossaryMap: config.wordGlossaryMap || {},
            isReviewMode: Boolean(config.isReviewMode),
            lessonId: config.lessonId || null,
            wire: config.wire,

            currentIndex: Number(config.currentIndex || 0),
            hearts: Number(config.hearts ?? 5),
            hintsRemaining: Number(config.hintsRemaining ?? 3),
            correctCount: Number(config.correctCount || 0),
            sessionXpEarned: Number(config.sessionXpEarned || 0),

            selectedAnswer: '',
            translationMode: 'word_bank',
            speakingSimilarity: null,
            selectedWordIndices: [],
            selectedLeftKey: null,
            selectedRightKey: null,
            matchedPairs: {},
            matchWrongPair: {},
            matchMistakes: 0,

            hintUsedForCurrent: false,
            activeHintBox: '',
            hintErrorMessage: '',
            eliminatedOptions: [],
            hintedMatchPair: {},
            inspectedWord: null,

            checked: false,
            isCorrect: false,
            feedbackCorrectAnswer: '',
            feedbackArabicExplanation: '',
            feedbackHint: '',
            finalizing: false,
            offlineCompletionSummary: null,

            slowSpeech: false,
            speakingSentence: false,
            boundaryStart: -1,
            boundaryEnd: -1,

            get currentQuestion() {
                return this.questions[this.currentIndex] || null;
            },

            progressPercentage() {
                const total = this.questions.length;
                if (total === 0) return 100;
                return Math.min(100, Math.round((this.correctCount / total) * 100));
            },

            toggleSentence(text, audioUrl) {
                window.speakSentence(text, {
                    slow: this.slowSpeech,
                    audioUrl: audioUrl || null,
                    onStateChange: (active) => { this.speakingSentence = active; },
                    onBoundary: (start, end) => { this.boundaryStart = start; this.boundaryEnd = end; }
                });
            },

            selectOption(option) {
                if (this.checked || this.eliminatedOptions.includes(option)) return;
                this.selectedAnswer = option;
            },

            toggleTranslationMode() {
                if (this.checked) return;
                this.translationMode = this.translationMode === 'word_bank' ? 'typing' : 'word_bank';
                this.selectedAnswer = '';
                this.speakingSimilarity = null;
                this.selectedWordIndices = [];
            },

            addWordFromBank(optionIndex) {
                if (this.checked || this.selectedWordIndices.includes(optionIndex)) return;
                this.selectedWordIndices.push(optionIndex);
            },

            removeWordFromAnswer(position) {
                if (this.checked || position < 0 || position >= this.selectedWordIndices.length) return;
                this.selectedWordIndices.splice(position, 1);
            },

            isOptionEliminated(label) {
                return this.eliminatedOptions.includes(label);
            },

            isWordUsed(optIdx) {
                return this.selectedWordIndices.includes(optIdx);
            },

            inspectWord(rawWord) {
                if (!rawWord) return;
                const lower = String(rawWord).toLowerCase();
                const entry = this.wordGlossaryMap[lower] || {
                    word: rawWord,
                    translation: rawWord,
                    explanation: 'مصطلح تقني ورد في نص سؤال الامتحان.',
                };
                this.inspectedWord = entry;
                window.speakEnglish(entry.word, 0.95);
            },

            closeWordPopover() {
                this.inspectedWord = null;
            },

            useHint() {
                const q = this.currentQuestion;
                if (!q || this.checked || this.hintUsedForCurrent || this.hintsRemaining <= 0) return;

                this.hintsRemaining = Math.max(0, this.hintsRemaining - 1);
                this.hintUsedForCurrent = true;
                this.hintErrorMessage = '';

                if (Array.isArray(q.hint_eliminated_options) && q.hint_eliminated_options.length > 0) {
                    this.eliminatedOptions = [...q.hint_eliminated_options];
                    if (this.eliminatedOptions.includes(this.selectedAnswer)) {
                        this.selectedAnswer = '';
                    }
                }

                if (q.type === 'word_matching' && q.match_pairs) {
                    for (const [en, ar] of Object.entries(q.match_pairs)) {
                        if (!Object.prototype.hasOwnProperty.call(this.matchedPairs, en)) {
                            this.hintedMatchPair = { left: en, right: ar };
                            this.activeHintBox = `تلميح المطابقة: تم تمييز زوج متطابق باللون الكهرماني (${en}).`;
                            return;
                        }
                    }
                    this.activeHintBox = 'تم إكمال جميع الأزواج المتطابقة.';
                    return;
                }

                this.activeHintBox = q.precomputed_hint || q.hint || '';
            },

            resolveSubmittedAnswer() {
                const q = this.currentQuestion;
                if (!q) return '';

                if ((q.type === 'translation' || q.type === 'dictation')
                    && Array.isArray(q.options) && q.options.length > 0
                    && this.translationMode === 'word_bank') {
                    return this.selectedWordIndices
                        .map((idx) => q.options[idx] ?? '')
                        .filter((w) => w !== '')
                        .join(' ')
                        .trim();
                }

                return String(this.selectedAnswer || '').trim();
            },

            canCheck() {
                const q = this.currentQuestion;
                if (!q || this.checked || q.type === 'word_matching') return false;

                if ((q.type === 'translation' || q.type === 'dictation')
                    && Array.isArray(q.options) && q.options.length > 0
                    && this.translationMode === 'word_bank') {
                    return this.selectedWordIndices.length > 0;
                }

                return String(this.selectedAnswer || '').trim() !== '';
            },

            checkAnswer() {
                const q = this.currentQuestion;
                if (!q || this.checked) return;

                const submitted = this.resolveSubmittedAnswer();
                if (!submitted) return;

                let correct = false;
                if (q.type === 'speaking') {
                    this.speakingSimilarity = window.computeSimilarPercent(submitted, q.expected_answer || '');
                    correct = this.speakingSimilarity >= 75;
                } else {
                    const actualNorm = window.normalizeQuizText(submitted);
                    const expectedNorm = window.normalizeQuizText(q.expected_answer || '');
                    correct = actualNorm !== '' && actualNorm === expectedNorm;
                }

                this.isCorrect = correct;
                this.checked = true;
                this.feedbackCorrectAnswer = q.expected_answer || '';
                this.feedbackArabicExplanation = q.explanation_ar || '';
                this.feedbackHint = q.hint || '';

                if (correct) {
                    this.correctCount++;
                    if (this.isReviewMode) {
                        this.sessionXpEarned += 5;
                    }
                } else if (!this.isReviewMode) {
                    this.hearts = Math.max(0, this.hearts - 1);
                }

                window.playFeedbackTone(correct);

                // Non-blocking background sync to Laravel when online, or queue in IndexedDB when offline
                if (navigator.onLine && this.wire) {
                    Promise.resolve(this.wire.syncClientAnswer(q.id, submitted, 0, this.hintUsedForCurrent))
                        .catch(() => {
                            if (window.DataLingoOffline) {
                                window.DataLingoOffline.enqueueAnswer({
                                    question_id: q.id,
                                    submitted_answer: submitted,
                                    match_mistakes: 0,
                                    hint_used: this.hintUsedForCurrent,
                                });
                            }
                        });
                } else if (window.DataLingoOffline) {
                    window.DataLingoOffline.enqueueAnswer({
                        question_id: q.id,
                        submitted_answer: submitted,
                        match_mistakes: 0,
                        hint_used: this.hintUsedForCurrent,
                    });
                }
            },

            recordSpokenTranscript(transcript) {
                if (this.checked) return;
                this.selectedAnswer = String(transcript || '').trim();
                if (this.selectedAnswer !== '') {
                    this.checkAnswer();
                }
            },

            completeSelfSpeakingCheck() {
                const q = this.currentQuestion;
                if (!q || this.checked) return;
                this.selectedAnswer = q.expected_answer || '';
                this.checkAnswer();
            },

            selectMatchLeft(leftWord) {
                if (this.checked || Object.prototype.hasOwnProperty.call(this.matchedPairs, leftWord)) return;
                this.matchWrongPair = {};
                this.selectedLeftKey = this.selectedLeftKey === leftWord ? null : leftWord;
                if (this.selectedLeftKey !== null && this.selectedRightKey !== null) {
                    this.evaluateMatchPair();
                }
            },

            selectMatchRight(rightWord) {
                if (this.checked || Object.values(this.matchedPairs).includes(rightWord)) return;
                this.matchWrongPair = {};
                this.selectedRightKey = this.selectedRightKey === rightWord ? null : rightWord;
                if (this.selectedLeftKey !== null && this.selectedRightKey !== null) {
                    this.evaluateMatchPair();
                }
            },

            evaluateMatchPair() {
                const q = this.currentQuestion;
                if (!q || q.type !== 'word_matching') return;

                const left = String(this.selectedLeftKey);
                const right = String(this.selectedRightKey);
                const expectedPairs = q.match_pairs || {};

                this.selectedLeftKey = null;
                this.selectedRightKey = null;

                const isMatch = Object.prototype.hasOwnProperty.call(expectedPairs, left)
                    && window.normalizeQuizText(String(expectedPairs[left])) === window.normalizeQuizText(right);

                if (!isMatch) {
                    this.matchMistakes++;
                    this.matchWrongPair = { left, right };
                    window.playFeedbackTone(false);

                    if (!this.isReviewMode) {
                        this.hearts = Math.max(0, this.hearts - 1);
                        if (this.wire) {
                            this.wire.syncClientHeartLoss();
                        }
                        if (this.hearts <= 0) {
                            this.finalizing = true;
                            if (this.wire) {
                                this.wire.finalizeClientSession(this.hintsRemaining);
                            }
                            return;
                        }
                    }

                    setTimeout(() => {
                        this.matchWrongPair = {};
                    }, 650);
                    return;
                }

                this.matchedPairs = { ...this.matchedPairs, [left]: right };
                this.matchWrongPair = {};
                window.speakEnglish(left, 0.95);

                if (Object.keys(this.matchedPairs).length < Object.keys(expectedPairs).length) {
                    window.playFeedbackTone(true);
                    return;
                }

                this.isCorrect = true;
                this.checked = true;
                this.correctCount++;
                this.feedbackCorrectAnswer = 'تمت مطابقة جميع الأزواج بنجاح';
                this.feedbackArabicExplanation = q.explanation_ar || '';
                this.feedbackHint = q.hint || '';
                window.playFeedbackTone(true);

                if (this.isReviewMode) {
                    this.sessionXpEarned += 5;
                }

                if (navigator.onLine && this.wire) {
                    Promise.resolve(this.wire.syncClientAnswer(q.id, { ...this.matchedPairs }, this.matchMistakes, this.hintUsedForCurrent))
                        .catch(() => {
                            if (window.DataLingoOffline) {
                                window.DataLingoOffline.enqueueAnswer({
                                    question_id: q.id,
                                    submitted_answer: { ...this.matchedPairs },
                                    match_mistakes: this.matchMistakes,
                                    hint_used: this.hintUsedForCurrent,
                                });
                            }
                        });
                } else if (window.DataLingoOffline) {
                    window.DataLingoOffline.enqueueAnswer({
                        question_id: q.id,
                        submitted_answer: { ...this.matchedPairs },
                        match_mistakes: this.matchMistakes,
                        hint_used: this.hintUsedForCurrent,
                    });
                }
            },

            nextQuestion() {
                if (!this.checked) return;

                if (!this.isReviewMode && this.hearts <= 0) {
                    this.finishClientSession();
                    return;
                }

                if (this.currentIndex + 1 < this.questions.length) {
                    this.currentIndex++;
                    this.resetQuestionInput();
                    return;
                }

                this.finishClientSession();
            },

            finishClientSession() {
                const total = Math.max(1, this.questions.length);
                const score = Math.round((this.correctCount / total) * 100);

                if (!navigator.onLine) {
                    if (!this.isReviewMode && this.lessonId && window.DataLingoOffline) {
                        window.DataLingoOffline.enqueueLessonCompletion({
                            lesson_id: this.lessonId,
                            score_percentage: score,
                        });
                    }
                    this.offlineCompletionSummary = {
                        score_percentage: score,
                        passed: score >= 70,
                        correct_count: this.correctCount,
                        total_count: total,
                    };
                    return;
                }

                this.finalizing = true;
                if (this.wire) {
                    this.wire.finalizeClientSession(this.hintsRemaining);
                }
            },

            resetQuestionInput() {
                this.selectedAnswer = '';
                this.translationMode = 'word_bank';
                this.speakingSimilarity = null;
                this.selectedWordIndices = [];
                this.selectedLeftKey = null;
                this.selectedRightKey = null;
                this.matchedPairs = {};
                this.matchWrongPair = {};
                this.matchMistakes = 0;
                this.hintUsedForCurrent = false;
                this.activeHintBox = '';
                this.hintErrorMessage = '';
                this.eliminatedOptions = [];
                this.hintedMatchPair = {};
                this.inspectedWord = null;
                this.checked = false;
                this.isCorrect = false;
                this.feedbackCorrectAnswer = '';
                this.feedbackArabicExplanation = '';
                this.feedbackHint = '';
                this.speakingSentence = false;
                this.boundaryStart = -1;
                this.boundaryEnd = -1;
            }
        };
    };

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js').catch(function () {});
        });
    }
</script>
<script src="/js/offline-sync.js"></script>
@livewireScripts
