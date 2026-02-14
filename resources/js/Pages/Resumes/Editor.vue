<script setup>
import { ref, reactive, computed } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import axios from 'axios';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

// ─── Props ───────────────────────────────────
const props = defineProps({
    resume: Object,
});

// ─── Reactive Form Data ──────────────────────────────
const form = useForm({
    // Personal Details
    title: props.resume?.title || 'Untitled Resume',
    personal: {
        fullName: props.resume?.metadata?.personal?.fullName || '',
        email: props.resume?.metadata?.personal?.email || '',
        phone: props.resume?.metadata?.personal?.phone || '',
        location: props.resume?.metadata?.personal?.location || '',
        summary: props.resume?.metadata?.personal?.summary || '',
    },
    
    // Experiences
    experiences: props.resume?.experiences || [],
    
    // Educations
    educations: props.resume?.educations || [],
    
    // Skills
    skills: props.resume?.skills || [],
});

// ─── Add/Remove Functions ────────────────────────────
const addExperience = () => {
    form.experiences.push({
        company: '',
        position: '',
        location: '',
        start_date: '',
        end_date: '',
        is_current: false,
        description: '',
        sort_order: form.experiences.length,
    });
};

const removeExperience = (index) => {
    form.experiences.splice(index, 1);
};

const addEducation = () => {
    form.educations.push({
        institution: '',
        degree: '',
        field_of_study: '',
        start_date: '',
        end_date: '',
        gpa: '',
        description: '',
        sort_order: form.educations.length,
    });
};

const removeEducation = (index) => {
    form.educations.splice(index, 1);
};

const addSkill = () => {
    form.skills.push({
        name: '',
        proficiency: 'intermediate',
        category: '',
        sort_order: form.skills.length,
    });
};

const removeSkill = (index) => {
    form.skills.splice(index, 1);
};

// ─── Save Resume ─────────────────────────────────────
const saveResume = () => {
    if (props.resume?.id) {
        form.put(route('resumes.update', props.resume.id), {
            preserveScroll: true,
            onSuccess: () => {
                // Success notification handled by backend
            },
        });
    } else {
        form.post(route('resumes.store'), {
            preserveScroll: true,
        });
    }
};

// ─── Computed: Group Skills by Category ──────────────
const groupedSkills = computed(() => {
    const groups = {};
    form.skills.forEach(skill => {
        const cat = skill.category || 'Other';
        if (!groups[cat]) groups[cat] = [];
        groups[cat].push(skill);
    });
    return groups;
});

// ─── AI Enhancement ─────────────────────────────────
const enhancingIndex = ref(null);   // which experience index is enhancing
const enhancingSummary = ref(false);
const aiError = ref('');

const enhanceText = async (textInput, context) => {
    aiError.value = '';
    try {
        const { data } = await axios.post('/api/ai/enhance-text', {
            text_input: textInput,
            context: context,
        });
        return data.enhanced_text;
    } catch (err) {
        aiError.value = err.response?.data?.error || 'AI enhancement failed. Please try again.';
        return null;
    }
};

const enhanceExperienceDescription = async (index) => {
    const exp = form.experiences[index];
    if (!exp.description || exp.description.trim().length < 5) {
        aiError.value = 'Please write at least a few words before enhancing.';
        return;
    }
    enhancingIndex.value = index;
    const result = await enhanceText(exp.description, 'experience');
    if (result) {
        exp.description = result;
    }
    enhancingIndex.value = null;
};

const enhanceSummary = async () => {
    if (!form.personal.summary || form.personal.summary.trim().length < 5) {
        aiError.value = 'Please write at least a few words before enhancing.';
        return;
    }
    enhancingSummary.value = true;
    const result = await enhanceText(form.personal.summary, 'summary');
    if (result) {
        form.personal.summary = result;
    }
    enhancingSummary.value = false;
};
</script>

<template>
    <AuthenticatedLayout>
        <div class="min-h-screen bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-50">
            
            <!-- ═══════════════════════════════════════ -->
            <!-- Sticky Header with Save Button -->
            <!-- ═══════════════════════════════════════ -->
            <header class="sticky top-0 z-50 backdrop-blur-xl bg-white/80 border-b border-slate-200 shadow-sm">
                <div class="max-w-[1800px] mx-auto px-6 py-4 flex items-center justify-between">
                    <div class="flex items-center gap-4">
                        <button 
                            @click="router.visit(route('resumes.index'))"
                            class="text-slate-600 hover:text-slate-900 transition"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                            </svg>
                        </button>
                        <div>
                            <h1 class="text-xl font-bold bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-transparent">
                                Resume Editor
                            </h1>
                            <p class="text-sm text-slate-500">{{ form.title }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <!-- Download PDF (only for saved resumes) -->
                        <a
                            v-if="props.resume?.id"
                            :href="route('resumes.download-pdf', props.resume.id)"
                            class="inline-flex items-center gap-2 px-5 py-2.5 bg-gradient-to-r from-emerald-600 to-teal-600 text-white font-semibold rounded-lg shadow-lg shadow-emerald-500/30 hover:shadow-xl hover:shadow-emerald-500/40 hover:scale-105 transition-all duration-300"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            Download PDF
                        </a>

                        <!-- Save Resume -->
                        <button
                            @click="saveResume"
                            :disabled="form.processing"
                            class="group relative px-6 py-2.5 bg-gradient-to-r from-blue-600 to-indigo-600 text-white font-semibold rounded-lg shadow-lg shadow-blue-500/30 hover:shadow-xl hover:shadow-blue-500/40 hover:scale-105 transition-all duration-300 disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <span v-if="form.processing" class="flex items-center gap-2">
                                <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                Saving...
                            </span>
                            <span v-else class="flex items-center gap-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
                                </svg>
                                Save Resume
                            </span>
                        </button>
                    </div>
                </div>
            </header>

            <!-- ═══════════════════════════════════════ -->
            <!-- Split Screen Layout -->
            <!-- ═══════════════════════════════════════ -->
            <div class="max-w-[1800px] mx-auto grid grid-cols-1 lg:grid-cols-2 gap-8 p-6">
                
                <!-- ─────────────────────────────────── -->
                <!-- LEFT PANEL: FORM AREA -->
                <!-- ─────────────────────────────────── -->
                <div class="space-y-6">
                    
                    <!-- Personal Details Section -->
                    <section class="bg-white rounded-2xl shadow-lg shadow-slate-200/50 p-6 border border-slate-100">
                        <h2 class="text-2xl font-bold text-slate-800 mb-4 flex items-center gap-2">
                            <span class="w-8 h-8 bg-gradient-to-br from-blue-500 to-indigo-500 text-white rounded-lg flex items-center justify-center text-sm font-bold">1</span>
                            Personal Details
                        </h2>
                        
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">Full Name</label>
                                <input 
                                    v-model="form.personal.fullName" 
                                    type="text"
                                    placeholder="John Doe"
                                    class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition"
                                />
                            </div>
                            
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-1">Email</label>
                                    <input 
                                        v-model="form.personal.email" 
                                        type="email"
                                        placeholder="john@example.com"
                                        class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition"
                                    />
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-1">Phone</label>
                                    <input 
                                        v-model="form.personal.phone" 
                                        type="tel"
                                        placeholder="+1 (555) 000-0000"
                                        class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition"
                                    />
                                </div>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">Location</label>
                                <input 
                                    v-model="form.personal.location" 
                                    type="text"
                                    placeholder="San Francisco, CA"
                                    class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition"
                                />
                            </div>
                            
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label class="block text-sm font-semibold text-slate-700">Professional Summary</label>
                                    <button
                                        @click="enhanceSummary"
                                        :disabled="enhancingSummary || !form.personal.summary"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-lg bg-gradient-to-r from-violet-600 to-fuchsia-500 text-white shadow-md shadow-violet-500/30 hover:shadow-lg hover:shadow-violet-500/40 hover:scale-105 transition-all duration-300 disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:scale-100"
                                    >
                                        <svg v-if="enhancingSummary" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                        <span v-else>✨</span>
                                        {{ enhancingSummary ? 'Enhancing...' : 'AI Enhance' }}
                                    </button>
                                </div>
                                <textarea 
                                    v-model="form.personal.summary" 
                                    rows="4"
                                    placeholder="A brief summary of your professional background..."
                                    class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition resize-none"
                                ></textarea>
                            </div>
                        </div>
                    </section>

                    <!-- Experience Section -->
                    <section class="bg-white rounded-2xl shadow-lg shadow-slate-200/50 p-6 border border-slate-100">
                        <div class="flex items-center justify-between mb-4">
                            <h2 class="text-2xl font-bold text-slate-800 flex items-center gap-2">
                                <span class="w-8 h-8 bg-gradient-to-br from-blue-500 to-indigo-500 text-white rounded-lg flex items-center justify-center text-sm font-bold">2</span>
                                Experience
                            </h2>
                            <button
                                @click="addExperience"
                                class="px-4 py-2 bg-blue-600 text-white text-sm font-semibold rounded-lg hover:bg-blue-700 transition"
                            >
                                + Add Experience
                            </button>
                        </div>
                        
                        <div v-if="form.experiences.length === 0" class="text-center py-8 text-slate-500">
                            No experience added yet. Click "Add Experience" to get started.
                        </div>
                        
                        <div v-else class="space-y-6">
                            <div 
                                v-for="(exp, index) in form.experiences" 
                                :key="index"
                                class="p-4 border border-slate-200 rounded-lg space-y-3 bg-slate-50"
                            >
                                <div class="flex justify-between items-start">
                                    <h3 class="font-semibold text-slate-700">Experience #{{ index + 1 }}</h3>
                                    <button
                                        @click="removeExperience(index)"
                                        class="text-red-600 hover:text-red-800 transition"
                                    >
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                        </svg>
                                    </button>
                                </div>
                                
                                <div class="grid grid-cols-2 gap-3">
                                    <input 
                                        v-model="exp.company" 
                                        placeholder="Company Name"
                                        class="px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm"
                                    />
                                    <input 
                                        v-model="exp.position" 
                                        placeholder="Position/Title"
                                        class="px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm"
                                    />
                                </div>
                                
                                <input 
                                    v-model="exp.location" 
                                    placeholder="Location"
                                    class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm"
                                />
                                
                                <div class="grid grid-cols-2 gap-3">
                                    <input 
                                        v-model="exp.start_date" 
                                        type="date"
                                        class="px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm"
                                    />
                                    <input 
                                        v-model="exp.end_date" 
                                        type="date"
                                        :disabled="exp.is_current"
                                        class="px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm disabled:bg-slate-100"
                                    />
                                </div>
                                
                                <label class="flex items-center gap-2 text-sm">
                                    <input 
                                        v-model="exp.is_current" 
                                        type="checkbox"
                                        class="w-4 h-4 text-blue-600 rounded focus:ring-2 focus:ring-blue-500"
                                    />
                                    <span class="text-slate-700">Currently working here</span>
                                </label>
                                
                                <div>
                                    <div class="flex items-center justify-between mb-1">
                                        <span class="text-xs text-slate-500">Description</span>
                                        <button
                                            @click="enhanceExperienceDescription(index)"
                                            :disabled="enhancingIndex === index || !exp.description"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-lg bg-gradient-to-r from-violet-600 to-fuchsia-500 text-white shadow-md shadow-violet-500/30 hover:shadow-lg hover:shadow-violet-500/40 hover:scale-105 transition-all duration-300 disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:scale-100"
                                        >
                                            <svg v-if="enhancingIndex === index" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                            </svg>
                                            <span v-else>✨</span>
                                            {{ enhancingIndex === index ? 'Enhancing...' : 'AI Enhance' }}
                                        </button>
                                    </div>
                                    <textarea 
                                        v-model="exp.description" 
                                        placeholder="Describe your responsibilities and achievements..."
                                        rows="3"
                                        class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm resize-none"
                                    ></textarea>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Education Section -->
                    <section class="bg-white rounded-2xl shadow-lg shadow-slate-200/50 p-6 border border-slate-100">
                        <div class="flex items-center justify-between mb-4">
                            <h2 class="text-2xl font-bold text-slate-800 flex items-center gap-2">
                                <span class="w-8 h-8 bg-gradient-to-br from-blue-500 to-indigo-500 text-white rounded-lg flex items-center justify-center text-sm font-bold">3</span>
                                Education
                            </h2>
                            <button
                                @click="addEducation"
                                class="px-4 py-2 bg-blue-600 text-white text-sm font-semibold rounded-lg hover:bg-blue-700 transition"
                            >
                                + Add Education
                            </button>
                        </div>
                        
                        <div v-if="form.educations.length === 0" class="text-center py-8 text-slate-500">
                            No education added yet. Click "Add Education" to get started.
                        </div>
                        
                        <div v-else class="space-y-6">
                            <div 
                                v-for="(edu, index) in form.educations" 
                                :key="index"
                                class="p-4 border border-slate-200 rounded-lg space-y-3 bg-slate-50"
                            >
                                <div class="flex justify-between items-start">
                                    <h3 class="font-semibold text-slate-700">Education #{{ index + 1 }}</h3>
                                    <button
                                        @click="removeEducation(index)"
                                        class="text-red-600 hover:text-red-800 transition"
                                    >
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                        </svg>
                                    </button>
                                </div>
                                
                                <input 
                                    v-model="edu.institution" 
                                    placeholder="Institution Name"
                                    class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm"
                                />
                                
                                <div class="grid grid-cols-2 gap-3">
                                    <input 
                                        v-model="edu.degree" 
                                        placeholder="Degree (e.g., B.S., M.S.)"
                                        class="px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm"
                                    />
                                    <input 
                                        v-model="edu.field_of_study" 
                                        placeholder="Field of Study"
                                        class="px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm"
                                    />
                                </div>
                                
                                <div class="grid grid-cols-3 gap-3">
                                    <input 
                                        v-model="edu.start_date" 
                                        type="date"
                                        class="px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm"
                                    />
                                    <input 
                                        v-model="edu.end_date" 
                                        type="date"
                                        class="px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm"
                                    />
                                    <input 
                                        v-model="edu.gpa" 
                                        type="number"
                                        step="0.01"
                                        placeholder="GPA (e.g., 3.8)"
                                        class="px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm"
                                    />
                                </div>
                                
                                <textarea 
                                    v-model="edu.description" 
                                    placeholder="Additional details (honors, activities, relevant coursework...)"
                                    rows="2"
                                    class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm resize-none"
                                ></textarea>
                            </div>
                        </div>
                    </section>

                    <!-- Skills Section -->
                    <section class="bg-white rounded-2xl shadow-lg shadow-slate-200/50 p-6 border border-slate-100">
                        <div class="flex items-center justify-between mb-4">
                            <h2 class="text-2xl font-bold text-slate-800 flex items-center gap-2">
                                <span class="w-8 h-8 bg-gradient-to-br from-blue-500 to-indigo-500 text-white rounded-lg flex items-center justify-center text-sm font-bold">4</span>
                                Skills
                            </h2>
                            <button
                                @click="addSkill"
                                class="px-4 py-2 bg-blue-600 text-white text-sm font-semibold rounded-lg hover:bg-blue-700 transition"
                            >
                                + Add Skill
                            </button>
                        </div>
                        
                        <div v-if="form.skills.length === 0" class="text-center py-8 text-slate-500">
                            No skills added yet. Click "Add Skill" to get started.
                        </div>
                        
                        <div v-else class="space-y-3">
                            <div 
                                v-for="(skill, index) in form.skills" 
                                :key="index"
                                class="p-3 border border-slate-200 rounded-lg flex items-center gap-3 bg-slate-50"
                            >
                                <input 
                                    v-model="skill.name" 
                                    placeholder="Skill name"
                                    class="flex-1 px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm"
                                />
                                
                                <select 
                                    v-model="skill.proficiency"
                                    class="px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm"
                                >
                                    <option value="beginner">Beginner</option>
                                    <option value="intermediate">Intermediate</option>
                                    <option value="advanced">Advanced</option>
                                    <option value="expert">Expert</option>
                                </select>
                                
                                <input 
                                    v-model="skill.category" 
                                    placeholder="Category"
                                    class="w-32 px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm"
                                />
                                
                                <button
                                    @click="removeSkill(index)"
                                    class="text-red-600 hover:text-red-800 transition"
                                >
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </section>
                    
                </div>

                <!-- ─────────────────────────────────── -->
                <!-- RIGHT PANEL: LIVE PREVIEW (A4) -->
                <!-- ─────────────────────────────────── -->
                <div class="lg:sticky lg:top-24 h-fit">
                    <div class="bg-white rounded-2xl shadow-2xl shadow-slate-300/50 p-2 border border-slate-200">
                        
                        <!-- A4 Page Preview -->
                        <div 
                            class="bg-white w-full aspect-[1/1.414] overflow-auto shadow-inner"
                            style="max-height: calc(100vh - 140px);"
                        >
                            <div class="p-12 space-y-6">
                                
                                <!-- Header: Personal Details -->
                                <div class="border-b-2 border-slate-800 pb-4">
                                    <h1 class="text-4xl font-bold text-slate-900">
                                        {{ form.personal.fullName || 'Your Name' }}
                                    </h1>
                                    <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-slate-600">
                                        <span v-if="form.personal.email">{{ form.personal.email }}</span>
                                        <span v-if="form.personal.phone">{{ form.personal.phone }}</span>
                                        <span v-if="form.personal.location">{{ form.personal.location }}</span>
                                    </div>
                                </div>

                                <!-- Professional Summary -->
                                <div v-if="form.personal.summary">
                                    <p class="text-sm text-slate-700 leading-relaxed">
                                        {{ form.personal.summary }}
                                    </p>
                                </div>

                                <!-- Experience -->
                                <div v-if="form.experiences.length > 0">
                                    <h2 class="text-xl font-bold text-slate-900 mb-3 uppercase tracking-wide border-b border-slate-300 pb-1">
                                        Experience
                                    </h2>
                                    <div class="space-y-4">
                                        <div v-for="exp in form.experiences" :key="exp.sort_order" class="space-y-1">
                                            <div class="flex justify-between items-baseline">
                                                <h3 class="font-bold text-slate-900">{{ exp.position || 'Position' }}</h3>
                                                <span class="text-xs text-slate-500">
                                                    {{ exp.start_date || 'Start' }} — {{ exp.is_current ? 'Present' : (exp.end_date || 'End') }}
                                                </span>
                                            </div>
                                            <div class="text-sm text-slate-700">
                                                {{ exp.company || 'Company' }}
                                                <span v-if="exp.location" class="text-slate-500"> • {{ exp.location }}</span>
                                            </div>
                                            <p v-if="exp.description" class="text-sm text-slate-600 leading-relaxed">
                                                {{ exp.description }}
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Education -->
                                <div v-if="form.educations.length > 0">
                                    <h2 class="text-xl font-bold text-slate-900 mb-3 uppercase tracking-wide border-b border-slate-300 pb-1">
                                        Education
                                    </h2>
                                    <div class="space-y-4">
                                        <div v-for="edu in form.educations" :key="edu.sort_order" class="space-y-1">
                                            <div class="flex justify-between items-baseline">
                                                <h3 class="font-bold text-slate-900">{{ edu.institution || 'Institution' }}</h3>
                                                <span class="text-xs text-slate-500">
                                                    {{ edu.start_date || 'Start' }} — {{ edu.end_date || 'End' }}
                                                </span>
                                            </div>
                                            <div class="text-sm text-slate-700">
                                                {{ edu.degree || 'Degree' }}
                                                <span v-if="edu.field_of_study"> in {{ edu.field_of_study }}</span>
                                                <span v-if="edu.gpa" class="text-slate-500"> • GPA: {{ edu.gpa }}</span>
                                            </div>
                                            <p v-if="edu.description" class="text-sm text-slate-600 leading-relaxed">
                                                {{ edu.description }}
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Skills (Grouped by Category) -->
                                <div v-if="form.skills.length > 0">
                                    <h2 class="text-xl font-bold text-slate-900 mb-3 uppercase tracking-wide border-b border-slate-300 pb-1">
                                        Skills
                                    </h2>
                                    <div class="space-y-2">
                                        <div v-for="(skills, category) in groupedSkills" :key="category">
                                            <h3 class="text-sm font-semibold text-slate-800">{{ category }}</h3>
                                            <div class="flex flex-wrap gap-2 mt-1">
                                                <span 
                                                    v-for="skill in skills" 
                                                    :key="skill.sort_order"
                                                    class="px-3 py-1 bg-slate-100 text-slate-700 text-xs font-medium rounded-full"
                                                >
                                                    {{ skill.name || 'Skill' }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>
                        
                        <div class="text-center text-xs text-slate-400 mt-2">
                            Live Preview • A4 Format
                        </div>
                    </div>
                </div>
                
            </div>

            <!-- AI Error Toast -->
            <Transition
                enter-active-class="transition ease-out duration-300"
                enter-from-class="translate-y-4 opacity-0"
                enter-to-class="translate-y-0 opacity-100"
                leave-active-class="transition ease-in duration-200"
                leave-from-class="translate-y-0 opacity-100"
                leave-to-class="translate-y-4 opacity-0"
            >
                <div v-if="aiError" class="fixed bottom-6 right-6 z-50 bg-red-600 text-white px-5 py-3 rounded-xl shadow-2xl shadow-red-600/30 flex items-center gap-3 max-w-md">
                    <span class="text-sm">{{ aiError }}</span>
                    <button @click="aiError = ''" class="text-white/80 hover:text-white">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </Transition>
        </div>
    </AuthenticatedLayout>
</template>
