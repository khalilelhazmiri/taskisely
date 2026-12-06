import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import TaskCard from '@/components/TaskCard.vue'
import { toDayString } from '@/utils/date'
import { makeTask } from './fixtures'

describe('TaskCard', () => {
  it('renders title, tags, priority and due date', () => {
    const wrapper = mount(TaskCard, {
      props: {
        task: makeTask({
          title: 'Ship it',
          tags: ['api', 'urgent'],
          priority: 'high',
          dueDate: toDayString(new Date()),
        }),
      },
    })

    expect(wrapper.text()).toContain('Ship it')
    expect(wrapper.text()).toContain('#api')
    expect(wrapper.text()).toContain('High')
    expect(wrapper.text()).toContain('Today')
  })

  it('shows the project only when asked', () => {
    const task = makeTask({ project: { id: 7, name: 'Mobile', color: '#000000' } })
    expect(mount(TaskCard, { props: { task } }).text()).not.toContain('Mobile')
    expect(mount(TaskCard, { props: { task, showProject: true } }).text()).toContain('Mobile')
  })

  it('strikes through done tasks', () => {
    const wrapper = mount(TaskCard, { props: { task: makeTask({ status: 'done' }) } })
    expect(wrapper.find('h4').classes()).toContain('line-through')
  })

  it('emits open on click and Enter', async () => {
    const task = makeTask()
    const wrapper = mount(TaskCard, { props: { task } })

    await wrapper.trigger('click')
    await wrapper.trigger('keydown', { key: 'Enter' })

    expect(wrapper.emitted('open')).toEqual([[task], [task]])
  })
})
