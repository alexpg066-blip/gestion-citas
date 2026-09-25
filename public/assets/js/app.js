document.addEventListener('DOMContentLoaded', () => {
  const configuredBase = document.body.dataset.baseUrl || '/';
  const normalizedBase = configuredBase === '/' ? '' : configuredBase.replace(/\/$/, '');
  const appUrl = (path) => `${normalizedBase}/${String(path).replace(/^\//, '')}`;

  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!window.confirm(form.dataset.confirm || '¿Desea continuar?')) {
        event.preventDefault();
      }
    });
  });

  const patientInput = document.querySelector('#patient_document');
  const patientStatus = document.querySelector('#patient-status');
  const doctor = document.querySelector('#doctor_id');
  const room = document.querySelector('#room_id');
  const date = document.querySelector('#appointment_date');
  const time = document.querySelector('#appointment_time');
  const status = document.querySelector('#availability-status');

  async function loadActiveDoctors() {
    if (!doctor || doctor.dataset.loadActive !== '1') return;
    try {
      const response = await fetch(appUrl('/api/doctors'), {
        headers: { Accept: 'application/json' },
      });
      if (response.status === 401) {
        window.location.assign(appUrl('/login'));
        return;
      }
      if (!response.ok) return;
      const data = await response.json();
      if (!Array.isArray(data.doctors) || data.doctors.length === 0) return;
      const selectedValue = doctor.value;
      const options = data.doctors
        .map((item) => `<option value="${item.id}">${item.first_name} ${item.last_name} - ${item.specialty}</option>`)
        .join('');
      doctor.innerHTML = `<option value="">Seleccione</option>${options}`;
      if (selectedValue) {
        doctor.value = selectedValue;
      }
    } catch (error) {
      console.warn('No se pudieron cargar los médicos activos.', error);
    }
  }

  let patientRequestController = null;
  async function validatePatientDocument() {
    if (!patientInput || !patientStatus) return;
    const documentValue = patientInput.value.trim();
    if (documentValue.length < 5) {
      patientStatus.textContent = 'Ingrese un documento válido para buscar al paciente.';
      return;
    }

    if (patientRequestController) patientRequestController.abort();
    patientRequestController = new AbortController();
    patientStatus.textContent = 'Buscando paciente...';

    try {
      const params = new URLSearchParams({ document: documentValue });
      const response = await fetch(`${appUrl('/api/patient')}?${params.toString()}`, {
        headers: { Accept: 'application/json' },
        signal: patientRequestController.signal,
      });
      if (response.status === 401) {
        window.location.assign(appUrl('/login'));
        return;
      }
      if (!response.ok) {
        patientStatus.textContent = 'No fue posible verificar el paciente.';
        return;
      }

      const data = await response.json();
      if (data.exists && data.patient) {
        patientStatus.textContent = `Paciente registrado: ${data.patient.first_name} ${data.patient.last_name}`;
        patientStatus.style.color = '#0f766e';
      } else {
        patientStatus.textContent = 'Paciente no registrado. Debe crear primero el paciente.';
        patientStatus.style.color = '#b91c1c';
      }
    } catch (error) {
      if (error.name !== 'AbortError') {
        patientStatus.textContent = 'No se pudo verificar el documento del paciente.';
      }
    }
  }

  if (doctor && room && date && time && status) {
    const form = document.querySelector('#appointment-form, #reschedule-form');
    const excludeId = form && form.dataset.appointmentId ? form.dataset.appointmentId : '';
    let requestController = null;
    async function loadAvailability() {
      time.innerHTML = '<option value="">Seleccione médico, consultorio y fecha</option>';
      status.textContent = '';
      if (!doctor.value || !room.value || !date.value) return;
      if (requestController) requestController.abort();
      requestController = new AbortController();
      status.textContent = 'Consultando disponibilidad...';
      time.disabled = true;

      try {
        const params = new URLSearchParams({
          doctor_id: doctor.value,
          room_id: room.value,
          date: date.value,
        });
        if (excludeId) {
          params.set('exclude_id', excludeId);
        }
        const response = await fetch(`${appUrl('/api/availability')}?${params.toString()}`, {
          headers: { Accept: 'application/json' },
          signal: requestController.signal,
        });
        if (response.status === 401) {
          window.location.assign(appUrl('/login'));
          return;
        }
        if (!response.ok) throw new Error('No fue posible consultar la disponibilidad.');
        const data = await response.json();
        const selected = time.dataset.selected || '';
        time.innerHTML = '<option value="">Seleccione una hora</option>';
        data.slots.forEach((slot) => {
          const option = document.createElement('option');
          option.value = slot;
          option.textContent = slot.slice(0, 5);
          option.selected = selected === slot;
          time.append(option);
        });

        if (data.slots.length === 0) {
          status.textContent = 'Consultorio o horario no disponibles para esta combinación.';
          status.style.color = '#b91c1c';
          return;
        }

        status.textContent = `${data.slots.length} horarios disponibles.`;
        status.style.color = '#0f766e';
      } catch (error) {
        if (error.name !== 'AbortError') {
          status.textContent = error.message;
          status.style.color = '#b91c1c';
        }
      } finally {
        time.disabled = false;
      }
    }

    [doctor, room, date].forEach((field) => field.addEventListener('change', loadAvailability));
    loadAvailability();
  }

  if (patientInput) {
    patientInput.addEventListener('blur', validatePatientDocument);
    patientInput.addEventListener('input', () => {
      if (patientInput.value.trim().length < 5) {
        patientStatus.textContent = '';
      }
    });
  }

  loadActiveDoctors();
});