package routes

import "testing"

func TestThinkingEnabled(t *testing.T) {
	tests := []struct {
		name      string
		model     string
		requested *bool
		want      bool
	}{
		{name: "default remains enabled", model: "mimo-v2.6-flash", want: true},
		{name: "legacy model suffix disables thinking", model: "mimo-v2.5-no-thinking", want: false},
		{name: "explicit false overrides model default", model: "mimo-v2.6-flash", requested: boolPointer(false), want: false},
		{name: "explicit true overrides model suffix", model: "mimo-v2.5-no-thinking", requested: boolPointer(true), want: true},
	}

	for _, test := range tests {
		t.Run(test.name, func(t *testing.T) {
			if got := thinkingEnabled(test.model, test.requested); got != test.want {
				t.Fatalf("thinkingEnabled(%q, %v) = %t, want %t", test.model, test.requested, got, test.want)
			}
		})
	}
}

func boolPointer(value bool) *bool {
	return &value
}
