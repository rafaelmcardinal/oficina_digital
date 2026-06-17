document.addEventListener("DOMContentLoaded", function () {
  const searchTypeRadios = document.querySelectorAll(
    'input[name="search_type"]',
  );
  const clienteCaseSelect = document.getElementById("id_cliente_case");
  const clienteSearchSelect = document.getElementById("id_cliente_search");
  const vinInput = document.getElementById("search_vin_input");
  const matriculaInput = document.getElementById("search_matricula_input");
  const veiculoSelect = document.getElementById("id_veiculo");
  const veiculoContainer = document.getElementById("veiculo-container");
  const clienteCaseContainer = document.getElementById(
    "cliente-case-container",
  );
  const btnSubmit = document.getElementById("btn-submit");

  const searchContainerCliente = document.getElementById(
    "search-container-cliente",
  );
  const searchContainerVin = document.getElementById("search-container-vin");
  const searchContainerMatricula = document.getElementById(
    "search-container-matricula",
  );

  console.log("Debug - Containers:", {
    cliente: searchContainerCliente,
    vin: searchContainerVin,
    matricula: searchContainerMatricula,
    clienteCase: clienteCaseContainer,
    radios: searchTypeRadios.length,
  });

  function getSearchType() {
    return (
      document.querySelector('input[name="search_type"]:checked')?.value ||
      "cliente"
    );
  }

  function resetClienteCaseFilter() {
    Array.from(clienteCaseSelect.options).forEach((option) => {
      option.hidden = false;
      option.disabled = option.value === "";
    });
  }

  function filterClienteCaseById(clienteId) {
    Array.from(clienteCaseSelect.options).forEach((option) => {
      if (option.value === "") {
        option.hidden = false;
        option.disabled = true;
        return;
      }
      const allowed = String(option.value) === String(clienteId);
      option.hidden = !allowed;
      option.disabled = !allowed;
    });
    clienteCaseSelect.value = clienteId || "";
  }

  function updateClienteCaseVisibility() {
    const searchType = getSearchType();
    if (searchType === "cliente") {
      clienteCaseContainer.style.display = "none";
    } else {
      const shouldShow = !!veiculoSelect.value;
      clienteCaseContainer.style.display = shouldShow ? "block" : "none";
    }
  }

  // Function to show toast notification
  function showToast(message, type = "error") {
    const toastContainer =
      document.querySelector(".toast-container") || createToastContainer();

    const bgClass =
      type === "error"
        ? "bg-danger text-white"
        : type === "warning"
          ? "bg-warning"
          : type === "success"
            ? "bg-success text-white"
            : "bg-info text-white";

    const toastHTML = `
      <div class="toast align-items-center ${bgClass} border-0" role="alert" aria-live="assertive" aria-atomic="true" data-bs-autohide="true" data-bs-delay="3000">
        <div class="d-flex">
          <div class="toast-body">${message}</div>
          <button type="button" class="btn-close btn-close-white me-2 m-auto p-3" data-bs-dismiss="toast"></button>
        </div>
      </div>
    `;

    toastContainer.insertAdjacentHTML("beforeend", toastHTML);
    const toastElement = toastContainer.lastElementChild;
    const toast = new bootstrap.Toast(toastElement);
    toast.show();

    toastElement.addEventListener("hidden.bs.toast", function () {
      toastElement.remove();
    });
  }

  function createToastContainer() {
    const container = document.createElement("div");
    container.className = "toast-container position-fixed top-0 end-0 p-3";
    container.style.zIndex = "2000";
    document.body.appendChild(container);
    return container;
  }

  function formatVehicleLabel(label) {
    return String(label || "")
      .replace(/\s*\([^)]*\)/g, "")
      .trim();
  }

  // Handle search type change
  searchTypeRadios.forEach((radio) => {
    radio.addEventListener("change", function () {
      const searchType = this.value;
      console.log("Search type changed to:", searchType);

      // Hide all search containers
      searchContainerCliente.style.display = "none";
      searchContainerVin.style.display = "none";
      searchContainerMatricula.style.display = "none";

      // Reset cliente do caso when changing VIN/Matrícula flows
      resetClienteCaseFilter();
      clienteCaseSelect.value = "";

      // Show selected search container
      if (searchType === "cliente") {
        searchContainerCliente.style.display = "block";
        clienteSearchSelect.value = "";
        console.log("Showing cliente container");
      } else if (searchType === "vin") {
        searchContainerVin.style.display = "block";
        vinInput.value = "";
        console.log("Showing VIN container");
      } else if (searchType === "matricula") {
        searchContainerMatricula.style.display = "block";
        matriculaInput.value = "";
        console.log("Showing matricula container");
      }

      updateClienteCaseVisibility();
    });
  });

  // Search by Cliente
  clienteSearchSelect.addEventListener("change", function () {
    const clienteId = this.value;
    clienteCaseSelect.value = clienteId || clienteCaseSelect.value || "";

    if (!clienteId) {
      return;
    }

    // Buscar veículos do cliente via AJAX
    fetch("./ajax/veiculos?id_cliente=" + clienteId)
      .then((response) => {
        if (!response.ok) {
          throw new Error("HTTP error " + response.status);
        }
        return response.text();
      })
      .then((text) => {
        console.log("Response:", text);
        try {
          return JSON.parse(text);
        } catch (e) {
          console.error("Invalid JSON:", text);
          throw new Error("Resposta inválida do servidor");
        }
      })
      .then((data) => {
        displayVehicles(data, "cliente");
      })
      .catch((error) => {
        console.error("Erro ao buscar veículos:", error);
        showToast("Erro ao carregar veículos", "error");
      });
  });

  // Search by VIN
  vinInput.addEventListener(
    "input",
    debounce(function () {
      const vin = this.value.trim();
      console.log("VIN input:", vin, "length:", vin.length);

      if (vin.length < 3) {
        return;
      }

      console.log("Fetching vehicles for VIN:", vin);
      fetch("./ajax/veiculos?vin=" + encodeURIComponent(vin))
        .then((response) => {
          console.log("VIN Response status:", response.status);
          return response.json();
        })
        .then((data) => {
          console.log("VIN Data received:", data);
          displayVehicles(data, "vin");
        })
        .catch((error) => {
          console.error("Erro ao buscar veículos por VIN:", error);
          showToast("Erro ao carregar veículos", "error");
        });
    }, 500),
  );

  // Show error when VIN field loses focus with insufficient data
  vinInput.addEventListener("blur", function () {
    const vin = this.value.trim();
    if (vin.length > 0 && vin.length < 3) {
      showToast(
        "Digite pelo menos 3 caracteres para pesquisar por VIN.",
        "warning",
      );
    }
  });

  // Search by Matricula
  matriculaInput.addEventListener(
    "input",
    debounce(function () {
      const matricula = this.value.trim();

      if (matricula.length < 2) {
        return;
      }

      fetch("./ajax/veiculos?matricula=" + encodeURIComponent(matricula))
        .then((response) => response.json())
        .then((data) => {
          displayVehicles(data, "matricula");
        })
        .catch((error) => {
          console.error("Erro ao buscar veículos:", error);
          showToast("Erro ao carregar veículos", "error");
        });
    }, 500),
  );

  // Show error when Matricula field loses focus with insufficient data
  matriculaInput.addEventListener("blur", function () {
    const matricula = this.value.trim();
    if (matricula.length > 0 && matricula.length < 2) {
      showToast(
        "Digite pelo menos 2 caracteres para pesquisar por matrícula.",
        "warning",
      );
    }
  });

  // Display vehicles in select
  function displayVehicles(data, searchType) {
    // Keep the current selected vehicle option
    const currentValue = veiculoSelect.value;
    const currentText =
      veiculoSelect.options[veiculoSelect.selectedIndex]?.text;
    const currentClienteId =
      veiculoSelect.options[veiculoSelect.selectedIndex]?.dataset?.clienteId ||
      clienteCaseSelect.value;

    veiculoSelect.innerHTML = "";

    // Re-add the current vehicle as the first option
    if (currentValue && currentText) {
      const currentOption = document.createElement("option");
      currentOption.value = currentValue;
      currentOption.dataset.clienteId = currentClienteId || "";
      currentOption.textContent = formatVehicleLabel(currentText);
      veiculoSelect.appendChild(currentOption);
    }

    if (data.length === 0) {
      const noResultOption = document.createElement("option");
      noResultOption.value = "";
      noResultOption.disabled = true;
      noResultOption.textContent = "Nenhum veículo encontrado";
      veiculoSelect.appendChild(noResultOption);

      // Show toast based on search type
      const messages = {
        cliente: "Nenhum veículo encontrado para este cliente.",
        vin: "Nenhum veículo encontrado com este VIN.",
        matricula: "Nenhum veículo encontrado com esta matrícula.",
      };
      showToast(
        messages[searchType] || "Nenhum veículo encontrado.",
        "warning",
      );
    } else {
      data.forEach((veiculo) => {
        // Don't add duplicate if it's already the current vehicle
        if (
          veiculo.id != currentValue ||
          String(veiculo.id_cliente || "") !== String(currentClienteId || "")
        ) {
          const option = document.createElement("option");
          option.value = veiculo.id;
          option.dataset.clienteId =
            veiculo.id_cliente || clienteSearchSelect.value || "";
          option.textContent = formatVehicleLabel(veiculo.text);
          veiculoSelect.appendChild(option);
        }
      });

      // Select the current value
      if (currentValue) {
        veiculoSelect.value = currentValue;
      }

      veiculoContainer.style.display = "block";

      if (searchType === "cliente") {
        resetClienteCaseFilter();
        clienteCaseSelect.value =
          clienteSearchSelect.value || clienteCaseSelect.value || "";
      }
    }

    updateClienteCaseVisibility();
  }

  // Debounce function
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

  // Vehicle select already has a value, so enable submit button
  if (veiculoSelect.value) {
    const selectedOption = veiculoSelect.options[veiculoSelect.selectedIndex];
    if (selectedOption?.dataset?.clienteId) {
      clienteCaseSelect.value = selectedOption.dataset.clienteId;
    }
    btnSubmit.disabled = !clienteCaseSelect.value;
  }

  veiculoSelect.addEventListener("change", function () {
    const selectedOption = this.options[this.selectedIndex];
    const searchType = getSearchType();
    const selectedClienteId = selectedOption?.dataset?.clienteId || "";

    if (searchType === "cliente") {
      resetClienteCaseFilter();
      clienteCaseSelect.value =
        clienteSearchSelect.value ||
        selectedClienteId ||
        clienteCaseSelect.value ||
        "";
    } else {
      if (selectedClienteId) {
        filterClienteCaseById(selectedClienteId);
      } else {
        resetClienteCaseFilter();
      }
    }

    updateClienteCaseVisibility();
    btnSubmit.disabled = !this.value || !clienteCaseSelect.value;
  });

  clienteCaseSelect.addEventListener("change", function () {
    btnSubmit.disabled = !veiculoSelect.value || !this.value;
  });

  Array.from(veiculoSelect.options).forEach((option) => {
    option.textContent = formatVehicleLabel(option.textContent);
  });

  updateClienteCaseVisibility();
});
