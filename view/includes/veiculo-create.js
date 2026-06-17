let isFirstLoad = true;

function normalizeVin(value) {
  return (value || "").trim().toUpperCase();
}

function normalizeMatricula(value) {
  return (value || "").trim().toUpperCase();
}

function debounce(func, wait) {
  let timeout;
  return function executedFunction(...args) {
    const later = () => {
      clearTimeout(timeout);
      func.apply(this, args);
    };

    clearTimeout(timeout);
    timeout = setTimeout(later, wait);
  };
}

function loadModelos(targetModeloId = null) {
  const marcaSelect = document.getElementById("veiculo-versao-modelo-marca-id");
  const marcaId = marcaSelect?.value || "";
  const selectModelo = document.getElementById("veiculo-versao-modelo-id");
  if (!selectModelo) {
    return Promise.resolve();
  }

  const currentModeloValue = isFirstLoad ? selectModelo.value : null;

  return fetch(
    "./view/includes/ajax/getModelos.php?marca=" + encodeURIComponent(marcaId),
  )
    .then((response) => response.json())
    .then((data) => {
      selectModelo.innerHTML = "";

      Object.entries(data).forEach(([id, nome]) => {
        const opt = document.createElement("option");
        opt.value = id;
        opt.textContent = nome;

        const shouldSelectFirstLoad = isFirstLoad && id == currentModeloValue;
        const shouldSelectTarget =
          targetModeloId !== null && id == targetModeloId;
        if (shouldSelectFirstLoad || shouldSelectTarget) {
          opt.selected = true;
        }

        selectModelo.appendChild(opt);
      });

      isFirstLoad = false;
    })
    .catch((error) => console.error("Erro ao carregar modelos:", error));
}

document.addEventListener("DOMContentLoaded", function () {
  const marcaSelect = document.getElementById("veiculo-versao-modelo-marca-id");
  const modeloSelect = document.getElementById("veiculo-versao-modelo-id");
  const vinInput = document.getElementById("veiculo-vin");
  const matriculaInput = document.getElementById("veiculo-matricula");
  const anoInput = document.getElementById("veiculo-ano");
  const form = document.querySelector("form.form-renderer");
  const isCreateForm = (form?.getAttribute("action") || "").includes(
    "veiculo/store",
  );

  if (!marcaSelect || !modeloSelect) {
    return;
  }

  loadModelos();

  if (!isCreateForm || !vinInput) {
    return;
  }

  let lastAutoFillVin = "";
  let lastAutoFillMatricula = "";
  let isAutoFilledLocked = false;
  let lockedVehicle = null;

  function setTextLocked(el, locked) {
    if (!el) {
      return;
    }

    el.readOnly = locked;
    el.classList.toggle("bg-light", locked);
  }

  function lockVehicleFields(existingVehicle) {
    isAutoFilledLocked = true;
    lockedVehicle = {
      vin: normalizeVin(existingVehicle.vin),
      matricula: normalizeMatricula(existingVehicle.matricula),
      id_marca: existingVehicle.id_marca
        ? String(existingVehicle.id_marca)
        : "",
      id_modelo: existingVehicle.id_modelo
        ? String(existingVehicle.id_modelo)
        : "",
    };

    setTextLocked(anoInput, true);
    marcaSelect.classList.add("bg-light");
    modeloSelect.classList.add("bg-light");
  }

  function unlockVehicleFields() {
    isAutoFilledLocked = false;
    lockedVehicle = null;
    lastAutoFillVin = "";
    lastAutoFillMatricula = "";

    setTextLocked(vinInput, false);
    setTextLocked(anoInput, false);
    marcaSelect.classList.remove("bg-light");
    modeloSelect.classList.remove("bg-light");
  }

  function keepLockedSelections() {
    if (!isAutoFilledLocked || !lockedVehicle) {
      return;
    }

    if (lockedVehicle.id_marca) {
      marcaSelect.value = lockedVehicle.id_marca;
    }
    if (lockedVehicle.id_modelo) {
      modeloSelect.value = lockedVehicle.id_modelo;
    }
  }

  function breakAutoFillLock(changedField) {
    if (!isAutoFilledLocked || !lockedVehicle) {
      return;
    }

    if (changedField === "matricula" && vinInput) {
      vinInput.value = "";
    }
    if (changedField === "vin" && matriculaInput) {
      matriculaInput.value = "";
    }

    unlockVehicleFields();
  }

  async function autoFillFromExistingVehicle(existingVehicle) {
    if (!existingVehicle) {
      return;
    }

    const incomingVin = normalizeVin(existingVehicle.vin);
    const incomingMatricula = normalizeMatricula(existingVehicle.matricula);
    if (
      (!incomingVin && !incomingMatricula) ||
      (incomingVin === lastAutoFillVin &&
        incomingMatricula === lastAutoFillMatricula)
    ) {
      return;
    }

    if (vinInput) {
      vinInput.value = existingVehicle.vin || "";
    }
    if (matriculaInput) {
      matriculaInput.value = existingVehicle.matricula || "";
    }
    if (anoInput) {
      anoInput.value = existingVehicle.ano || "";
    }

    if (existingVehicle.id_marca) {
      marcaSelect.value = String(existingVehicle.id_marca);
      await loadModelos(existingVehicle.id_modelo || null);
    }

    lockVehicleFields(existingVehicle);
    lastAutoFillVin = incomingVin;
    lastAutoFillMatricula = incomingMatricula;
  }

  modeloSelect.addEventListener("change", function () {
    if (!isAutoFilledLocked) {
      return;
    }

    if (lockedVehicle?.id_modelo) {
      this.value = lockedVehicle.id_modelo;
    }
  });

  vinInput.addEventListener(
    "input",
    debounce(async function () {
      const vin = normalizeVin(this.value);

      if (isAutoFilledLocked && lockedVehicle && vin !== lockedVehicle.vin) {
        breakAutoFillLock("vin");
      }

      if (vin.length < 3) {
        unlockVehicleFields();
        return;
      }

      try {
        const response = await fetch(
          "./ajax/veiculos?vin=" + encodeURIComponent(vin),
        );
        const data = await response.json();
        if (!Array.isArray(data) || data.length === 0) {
          return;
        }

        const exactMatch = data.find((item) => normalizeVin(item.vin) === vin);
        if (!exactMatch) {
          if (isAutoFilledLocked) {
            unlockVehicleFields();
          }
          return;
        }

        await autoFillFromExistingVehicle(exactMatch);
      } catch (error) {
        console.error("Erro ao pesquisar veículo por VIN:", error);
      }
    }, 450),
  );

  if (matriculaInput) {
    matriculaInput.addEventListener(
      "input",
      debounce(async function () {
        const matricula = normalizeMatricula(this.value);

        if (
          isAutoFilledLocked &&
          lockedVehicle &&
          matricula !== lockedVehicle.matricula
        ) {
          breakAutoFillLock("matricula");
        }

        if (matricula.length < 2) {
          return;
        }

        try {
          const response = await fetch(
            "./ajax/veiculos?matricula=" + encodeURIComponent(matricula),
          );
          const data = await response.json();
          if (!Array.isArray(data) || data.length === 0) {
            return;
          }

          const exactMatch = data.find(
            (item) => normalizeMatricula(item.matricula) === matricula,
          );

          if (!exactMatch) {
            if (isAutoFilledLocked) {
              unlockVehicleFields();
            }
            return;
          }

          await autoFillFromExistingVehicle(exactMatch);
        } catch (error) {
          console.error("Erro ao pesquisar veículo por matrícula:", error);
        }
      }, 450),
    );
  }

  marcaSelect.addEventListener("change", function () {
    if (isAutoFilledLocked) {
      keepLockedSelections();
      return;
    }

    loadModelos();
  });
});
