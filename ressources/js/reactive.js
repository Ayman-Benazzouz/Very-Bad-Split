let objectByName = new Map();
let registeringEffect = null;
let objetDependencies = new Map();
let domDependencies = new Map();
let isDomEffect = false;
let oldClickListeners = new Map();
let oldInputListeners = new Map();

function validateDataAttribute(dataStr, format) {
    if (!dataStr) {
        throw new Error(`L'attribut data est vide`);
    }

    if (format === 'fun') {
        const match = dataStr.match(/^(\w+)\.(\w+)\(['"]?([^'"()]*)['"]?\)$/);
        if (!match) {
            throw new Error(`Format invalide pour data-*fun: ${dataStr}. Format attendu: "object.function(arg)" ou "object.function('arg')"`);
        }
        const [, obj, fun, arg] = match;
        if (!objectByName.has(obj)) {
            throw new Error(`Objet non trouvé: ${obj}`);
        }
        return [obj, fun, arg];
    }

    const parts = dataStr.split('.');
    if (format === 'var' && parts.length !== 2) {
        throw new Error(`Format invalide pour data-*var: ${dataStr}. Format attendu: "object.property"`);
    }

    const [obj] = parts;
    if (!objectByName.has(obj)) {
        throw new Error(`Objet non trouvé: ${obj}`);
    }

    return parts;
}

function applyAndRegister(effect, isDom = false) {
    registeringEffect = effect;
    isDomEffect = isDom;
    effect();
    registeringEffect = null;
    isDomEffect = false;
}

function cleanupDomEffects() {
    for (let [element, listener] of oldClickListeners) {
        element.removeEventListener('click', listener);
    }
    oldClickListeners.clear();
    
    for (let [element, listener] of oldInputListeners) {
        element.removeEventListener('input', listener);
    }
    oldInputListeners.clear();
}

function reactive(passiveObject, name) {
    objetDependencies.set(passiveObject, new Map());
    
    const handler = {
        get(target, key) {
            if(registeringEffect !== null) {
                registerEffect(target, key);
            }
            return target[key];
        },
        set(target, key, value) {
            target[key] = value;
            trigger(target, key);
            return true;
        },
    };
    
    let reactiveObject = new Proxy(passiveObject, handler);
    objectByName.set(name, reactiveObject);
    return reactiveObject;
}

function startReactiveDom(subDOM = document) {
    cleanupDomEffects();
    
    const clickElements = subDOM.querySelectorAll("[data-onclick]");
    const textFunElements = subDOM.querySelectorAll("[data-textfun]");
    const textVarElements = subDOM.querySelectorAll("[data-textvar]");
    const styleFunElements = subDOM.querySelectorAll("[data-stylefun]");
    const htmlFunElements = subDOM.querySelectorAll("[data-htmlfun]");
    const srcVarElements = subDOM.querySelectorAll("[data-srcvar]");
    const classFunElements = subDOM.querySelectorAll("[data-classfun]");
    const inputElements = subDOM.querySelectorAll("[data-oninput]");
    
    for (let elementClickable of clickElements) {
        try {
            const [nomObjet, methode, argument] = validateDataAttribute(elementClickable.dataset.onclick, 'fun');
            const listener = (event) => {
                const objet = objectByName.get(nomObjet);
                objet[methode](argument);
            };
            oldClickListeners.set(elementClickable, listener);
            elementClickable.addEventListener('click', listener);
        } catch (error) {
            console.error(`Erreur sur data-onclick:`, error);
        }
    }
    
    for (let inputElement of inputElements) {
        try {
            const [nomObjet, prop] = validateDataAttribute(inputElement.dataset.oninput, 'var');
            const listener = (event) => {
                const objet = objectByName.get(nomObjet);
                objet[prop] = event.target.value;
            };
            oldInputListeners.set(inputElement, listener);
            inputElement.addEventListener('input', listener);
            applyAndRegister(() => { inputElement.value = objectByName.get(nomObjet)[prop] }, true);
        } catch (error) {
            console.error(`Erreur sur data-oninput:`, error);
        }
    }
    
    for (let elem of textFunElements) {
        try {
            const [obj, fun, arg] = validateDataAttribute(elem.dataset.textfun, 'fun');
            applyAndRegister(() => { elem.textContent = objectByName.get(obj)[fun](arg) }, true);
        } catch (error) {
            console.error(`Erreur sur data-textfun:`, error);
        }
    }
    
    for (let elem of textVarElements) {
        try {
            const [obj, prop] = validateDataAttribute(elem.dataset.textvar, 'var');
            applyAndRegister(() => { elem.textContent = objectByName.get(obj)[prop] }, true);
        } catch (error) {
            console.error(`Erreur sur data-textvar:`, error);
        }
    }
    
    for (let elem of styleFunElements) {
        try {
            const [obj, fun, arg] = validateDataAttribute(elem.dataset.stylefun, 'fun');
            applyAndRegister(() => { Object.assign(elem.style, objectByName.get(obj)[fun](arg)) }, true);
        } catch (error) {
            console.error(`Erreur sur data-stylefun:`, error);
        }
    }
    
    for (let elem of srcVarElements) {
        try {
            const [obj, prop] = validateDataAttribute(elem.dataset.srcvar, 'var');
            applyAndRegister(() => { elem.src = objectByName.get(obj)[prop] }, true);
        } catch (error) {
            console.error(`Erreur sur data-srcvar:`, error);
        }
    }
    
    for (let elem of classFunElements) {
        try {
            const [obj, fun, arg] = validateDataAttribute(elem.dataset.classfun, 'fun');
            applyAndRegister(() => {
                const newClasses = objectByName.get(obj)[fun](arg);
                if (Array.isArray(newClasses) || newClasses instanceof Set) {
                    elem.className = '';
                    elem.classList.add(...newClasses);
                } else if (typeof newClasses === 'object') {
                    for (let [className, active] of Object.entries(newClasses)) {
                        elem.classList.toggle(className, active);
                    }
                } else if (typeof newClasses === 'string') {
                    elem.className = newClasses;
                }
            }, true);
        } catch (error) {
            console.error(`Erreur sur data-classfun:`, error);
        }
    }
    
    for (let elem of htmlFunElements) {
        try {
            const [obj, fun, arg] = validateDataAttribute(elem.dataset.htmlfun, 'fun');
            applyAndRegister(() => {
                elem.innerHTML = objectByName.get(obj)[fun](arg);
                startReactiveDom(elem);
            }, true);
        } catch (error) {
            console.error(`Erreur sur data-htmlfun:`, error);
        }
    }
}

function registerEffect(target, key) {
    const dependencies = isDomEffect ? domDependencies : objetDependencies;
    const targetDependencies = dependencies.get(target);
    if (!targetDependencies) {
        dependencies.set(target, new Map());
    }
    const keyDependencies = dependencies.get(target);
    if (!keyDependencies.has(key)) {
        keyDependencies.set(key, new Set());
    }
    keyDependencies.get(key).add(registeringEffect);
}

function trigger(target, key) {
    const targetDependencies = objetDependencies.get(target);
    if (targetDependencies && targetDependencies.has(key)) {
        const effects = targetDependencies.get(key);
        for (let effect of effects) {
            effect();
        }
    }
    
    const domTargetDependencies = domDependencies.get(target);
    if (domTargetDependencies && domTargetDependencies.has(key)) {
        const effects = new Set(domTargetDependencies.get(key));
        for (let effect of effects) {
            effect();
        }
    }
}

export { applyAndRegister, reactive, startReactiveDom, trigger };