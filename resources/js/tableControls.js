import { router } from "@inertiajs/react";

export function tableControls(query) {
  // The task table also appears on My Tasks and individual project pages.
  const visit = (changes) => {
    const params = { ...query, ...changes };
    delete params.page;
    router.get(window.location.pathname, params);
  };

  const searchFieldChanged = (name, value) => {
    if ((query[name] ?? "") !== value) visit({ [name]: value || undefined });
  };

  return {
    searchFieldChanged,
    onKeyPress(name, event) {
      if (event.key === "Enter") searchFieldChanged(name, event.target.value);
    },
    sortChanged(name) {
      const ascending = query.sort_field === name && query.sort_direction === "asc";
      visit({ sort_field: name, sort_direction: ascending ? "desc" : "asc" });
    },
  };
}
