<script setup>
import { computed, ref } from 'vue'
import Badge from '../components/Badge.vue'
import Empty from '../components/Empty.vue'
import Field from '../components/Field.vue'
import Modal from '../components/Modal.vue'
import Page from '../components/Page.vue'
import { toneFor } from '../components/tone.js'
import { uid } from '../model'
import { go, useHack } from '../store'

const { state, update, flash } = useHack()

function emptyForm() {
  return {
    category: '',
    item: '',
    specification: '',
    quantity: '',
    unit: '',
    unitPrice: '',
    supplier: '',
    status: '',
    observation: '',
  }
}

function numericValue(value) {
  if (value === '' || value == null) return null
  const parsed = Number(value)
  return Number.isFinite(parsed) ? parsed : null
}

function money(value) {
  return Number(value || 0).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' })
}

function hasQuote(item) {
  return item.unitPrice !== '' && item.unitPrice != null && !/^\s*a cotar\s*$/i.test(item.status || '')
}

function isPending(item) {
  return !hasQuote(item)
}

const form = ref(emptyForm())
const search = ref('')
const categoryFilter = ref('')
const statusFilter = ref('')
const sortBy = ref('item')
const editing = computed(() => Boolean(form.value.id))
const removing = ref(null)
const saving = ref(false)
const items = computed(() => state.financialItems || [])
const quantity = computed(() => numericValue(form.value.quantity))
const unitPrice = computed(() => numericValue(form.value.unitPrice))
const calculatedTotal = computed(() => (
  quantity.value !== null && unitPrice.value !== null
    ? quantity.value * unitPrice.value
    : null
))
const categories = computed(() => [...new Set(items.value.map((item) => item.category).filter(Boolean))]
  .sort((a, b) => a.localeCompare(b, 'pt-BR')))
const statuses = computed(() => [...new Set(items.value.map((item) => item.status).filter(Boolean))]
  .sort((a, b) => a.localeCompare(b, 'pt-BR')))
const filteredItems = computed(() => {
  const query = search.value.trim().toLocaleLowerCase('pt-BR')
  const filtered = items.value.filter((item) => (
    (!query || String(item.item || '').toLocaleLowerCase('pt-BR').includes(query))
    && (!categoryFilter.value || item.category === categoryFilter.value)
    && (!statusFilter.value || item.status === statusFilter.value)
  ))
  return [...filtered].sort((a, b) => {
    if (sortBy.value === 'category') return String(a.category).localeCompare(String(b.category), 'pt-BR')
    if (sortBy.value === 'value') return (numericValue(a.total) ?? -1) - (numericValue(b.total) ?? -1)
    return String(a.item).localeCompare(String(b.item), 'pt-BR')
  })
})
const totalEstimated = computed(() => items.value.reduce((sum, item) => sum + (numericValue(item.total) ?? 0), 0))
const quotedCount = computed(() => items.value.filter(hasQuote).length)
const pendingCount = computed(() => items.value.filter(isPending).length)
const categoryTotals = computed(() => {
  const totals = new Map()
  items.value.forEach((item) => {
    if (!item.category) return
    totals.set(item.category, (totals.get(item.category) || 0) + (numericValue(item.total) ?? 0))
  })
  return [...totals.entries()].sort(([a], [b]) => String(a).localeCompare(String(b), 'pt-BR'))
})

function save() {
  if (saving.value) return
  const current = form.value
  if (!current.category.trim() || !current.item.trim() || !current.specification.trim() || !current.unit.trim() || !current.status.trim()) {
    flash('Preencha categoria, item, especificação, unidade e status.', 'err')
    return
  }
  if (quantity.value === null || quantity.value <= 0) {
    flash('Informe uma quantidade maior que zero.', 'err')
    return
  }
  if (current.unitPrice !== '' && (unitPrice.value === null || unitPrice.value < 0)) {
    flash('Informe um valor unitário válido e não negativo.', 'err')
    return
  }

  saving.value = true
  const record = {
    id: current.id || uid('financeiro'),
    category: current.category.trim(),
    item: current.item.trim(),
    specification: current.specification.trim(),
    quantity: quantity.value,
    unit: current.unit.trim(),
    unitPrice: unitPrice.value,
    total: unitPrice.value === null ? null : quantity.value * unitPrice.value,
    supplier: current.supplier.trim(),
    status: current.status.trim(),
    observation: current.observation.trim(),
  }
  update((draft) => {
    if (!Array.isArray(draft.financialItems)) draft.financialItems = []
    const index = draft.financialItems.findIndex((item) => item.id === record.id)
    if (index >= 0) draft.financialItems[index] = record
    else draft.financialItems.push(record)
  })
  flash(editing.value ? 'Item atualizado com sucesso.' : 'Item adicionado com sucesso.')
  form.value = emptyForm()
  saving.value = false
}

function edit(item) {
  form.value = {
    ...item,
    quantity: String(item.quantity),
    unitPrice: item.unitPrice == null ? '' : String(item.unitPrice),
    unit: item.unit || '',
    observation: item.observation || '',
  }
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

function cancelEdit() {
  form.value = emptyForm()
}

function removeItem() {
  if (!removing.value) return
  const name = removing.value.item
  update((draft) => {
    draft.financialItems = (draft.financialItems || []).filter((item) => item.id !== removing.value.id)
  })
  removing.value = null
  flash(`Item "${name}" excluído.`)
}
</script>

<template>
  <Page crumbs="Setores / Setor Financeiro" title="Setor Financeiro" subtitle="Gerenciamento de compras, orçamentos, fornecedores e despesas do Hackathon.">
    <template #actions>
      <button class="btn ghost" type="button" @click="go('gestao?aba=setores')">Voltar aos setores</button>
    </template>

    <section class="finance-section" aria-labelledby="finance-summary-title">
      <h2 id="finance-summary-title" class="section-title">Resumo Financeiro</h2>
      <div class="grid cols-4 finance-stats">
        <article class="card finance-stat">
          <span>Total Estimado</span>
          <strong>{{ money(totalEstimated) }}</strong>
        </article>
        <article class="card finance-stat">
          <span>Itens Cadastrados</span>
          <strong>{{ items.length }}</strong>
        </article>
        <article class="card finance-stat">
          <span>Itens Cotados</span>
          <strong>{{ quotedCount }}</strong>
        </article>
        <article class="card finance-stat">
          <span>Itens Pendentes</span>
          <strong>{{ pendingCount }}</strong>
        </article>
      </div>
    </section>

    <section class="card finance-section" aria-labelledby="finance-form-title">
      <h2 id="finance-form-title">{{ editing ? 'Editar Item' : 'Cadastro de Itens' }}</h2>
      <p class="stat-hint">Informe os dados da compra ou despesa. O valor total é calculado automaticamente.</p>
      <form class="finance-form" @submit.prevent="save">
        <Field label="Categoria" required>
          <input v-model="form.category" class="input" placeholder="Ex.: Coffee Break - Abertura" required />
        </Field>
        <Field label="Item" required>
          <input v-model="form.item" class="input" placeholder="Nome do produto ou serviço" required />
        </Field>
        <Field label="Especificação" required class="finance-span-2">
          <input v-model="form.specification" class="input" placeholder="Descrição, características e informações adicionais" required />
        </Field>
        <Field label="Quantidade por Unidade" required>
          <div class="finance-quantity">
            <input v-model="form.quantity" class="input" type="number" min="0.01" step="any" placeholder="Ex.: 10" required />
            <input v-model="form.unit" class="input" aria-label="Unidade de medida" placeholder="un, pacote, m..." required />
          </div>
        </Field>
        <Field label="Valor Unitário (R$)" hint="Deixe vazio enquanto aguarda cotação.">
          <input v-model="form.unitPrice" class="input" type="number" min="0" step="0.01" placeholder="R$ 0,00" />
        </Field>
        <Field label="Valor Total (R$)" hint="Calculado automaticamente; aguardando cotação quando não há valor unitário.">
          <input class="input finance-total" :value="calculatedTotal === null ? '' : money(calculatedTotal)" placeholder="Aguardando cotação" readonly aria-readonly="true" />
        </Field>
        <Field label="Fornecedor">
          <input v-model="form.supplier" class="input" placeholder="Fornecedor, loja ou origem (opcional)" />
        </Field>
        <Field label="Status" required>
          <input v-model="form.status" class="input" placeholder="Ex.: A cotar, Cotado, Aprovado" required />
        </Field>
        <Field label="Observação" class="finance-span-2">
          <textarea v-model="form.observation" class="input" placeholder="Comentários, pendências ou informações complementares" />
        </Field>
        <div class="finance-form-actions finance-span-2">
          <button class="btn finance-submit" type="submit" :disabled="saving">{{ editing ? 'Salvar alterações' : '+ Adicionar Item' }}</button>
          <button v-if="editing" class="btn ghost" type="button" @click="cancelEdit">Cancelar edição</button>
        </div>
      </form>
    </section>

    <section class="finance-section" aria-labelledby="finance-table-title">
      <div class="finance-section-heading">
        <div>
          <h2 id="finance-table-title">Controle de Compras e Despesas</h2>
          <p class="stat-hint">Pesquise, filtre, ordene e atualize os itens cadastrados.</p>
        </div>
      </div>
      <div class="filters finance-filters">
        <input v-model="search" class="input" type="search" placeholder="Buscar item pelo nome" aria-label="Buscar item pelo nome" />
        <select v-model="categoryFilter" class="input" aria-label="Filtrar por categoria">
          <option value="">Todas as categorias</option>
          <option v-for="category in categories" :key="category" :value="category">{{ category }}</option>
        </select>
        <select v-model="statusFilter" class="input" aria-label="Filtrar por status">
          <option value="">Todos os status</option>
          <option v-for="status in statuses" :key="status" :value="status">{{ status }}</option>
        </select>
        <select v-model="sortBy" class="input" aria-label="Ordenar itens">
          <option value="item">Ordenar: nome do item</option>
          <option value="category">Ordenar: categoria</option>
          <option value="value">Ordenar: valor</option>
        </select>
      </div>
      <div class="table-wrap">
        <table class="finance-table">
          <thead>
            <tr>
              <th>Categoria</th>
              <th>Item</th>
              <th>Especificação</th>
              <th>Quantidade por Unidade</th>
              <th>Valor Unitário (R$)</th>
              <th>Valor Total (R$)</th>
              <th>Fornecedor</th>
              <th>Status</th>
              <th>Observação</th>
              <th>Ações</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="filteredItems.length === 0">
              <td colspan="10"><Empty :title="items.length ? 'Nenhum item corresponde aos filtros.' : 'Nenhum item cadastrado ainda.'" text="Adicione um item para acompanhar as compras e despesas." /></td>
            </tr>
            <tr v-for="item in filteredItems" :key="item.id">
              <td>{{ item.category }}</td>
              <td><strong>{{ item.item }}</strong></td>
              <td>{{ item.specification }}</td>
              <td>{{ item.quantity }} {{ item.unit }}</td>
              <td>{{ item.unitPrice == null ? 'A cotar' : money(item.unitPrice) }}</td>
              <td>{{ item.total == null ? '—' : money(item.total) }}</td>
              <td>{{ item.supplier || '—' }}</td>
              <td><Badge :tone="toneFor(item.status)">{{ item.status }}</Badge></td>
              <td>{{ item.observation || '—' }}</td>
              <td>
                <div class="row-actions">
                  <button class="btn ghost small" type="button" @click="edit(item)">Editar</button>
                  <button class="btn ghost small" type="button" @click="removing = item">Excluir</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <section class="finance-section" aria-labelledby="finance-category-title">
      <h2 id="finance-category-title">Total Estimado por Categoria</h2>
      <p class="stat-hint">Agrupamento automático dos valores cadastrados por categoria.</p>
      <div class="table-wrap mt">
        <table>
          <thead><tr><th>Categoria</th><th>Total Estimado</th></tr></thead>
          <tbody>
            <tr v-if="categoryTotals.length === 0"><td colspan="2"><Empty title="Nenhuma categoria cadastrada." /></td></tr>
            <tr v-for="[category, total] in categoryTotals" :key="category">
              <td>{{ category }}</td>
              <td>{{ money(total) }}</td>
            </tr>
            <tr v-if="categoryTotals.length" class="finance-grand-total">
              <th>Total Geral</th>
              <th>{{ money(totalEstimated) }}</th>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <Modal v-if="removing" title="Excluir item?" subtitle="Esta ação não pode ser desfeita." @close="removing = null">
      <p>Confirma a exclusão de <strong>{{ removing.item }}</strong>?</p>
      <template #footer>
        <button class="btn ghost" type="button" @click="removing = null">Cancelar</button>
        <button class="btn danger" type="button" @click="removeItem">Excluir item</button>
      </template>
    </Modal>
  </Page>
</template>

<style scoped>
.finance-section { margin-top: var(--space-8); }
.finance-section > h2 { margin-bottom: var(--space-2); }
.finance-stats { margin-top: var(--space-4); }
.finance-stat { display: flex; flex-direction: column; gap: var(--space-2); }
.finance-stat span { color: var(--muted); font-size: var(--text-md); font-weight: 600; }
.finance-stat strong { font-size: var(--text-xl); }
.finance-form {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: var(--space-4);
  margin-top: var(--space-5);
}
.finance-span-2 { grid-column: span 2; }
.finance-quantity { display: grid; grid-template-columns: minmax(0, 1fr) minmax(90px, .55fr); gap: var(--space-2); }
.finance-total { color: var(--blue); font-weight: 650; }
.finance-form-actions { display: flex; flex-wrap: wrap; gap: var(--space-2); }
.finance-submit { min-width: 190px; }
.finance-section-heading { margin-bottom: var(--space-4); }
.finance-section-heading h2 { margin-bottom: var(--space-1); }
.finance-filters .input { flex: 1 1 190px; min-width: 170px; }
.finance-table { min-width: 1320px; }
.finance-grand-total th { background: var(--surface); color: var(--text); font-size: var(--text-md); }
.finance-grand-total th:last-child { text-align: right; }

@media (max-width: 760px) {
  .finance-form { grid-template-columns: 1fr; }
  .finance-span-2 { grid-column: auto; }
  .finance-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}

@media (max-width: 420px) {
  .finance-stats { grid-template-columns: 1fr; }
  .finance-quantity { grid-template-columns: 1fr; }
  .finance-submit { width: 100%; }
}
</style>
